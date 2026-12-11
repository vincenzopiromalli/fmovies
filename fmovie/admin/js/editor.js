(() => {
	"use strict";

	const settings = window.FMovieEditor;

	if (!settings || !document.getElementById("fmovie-fetch-id")) {
		return;
	}

	const block = Boolean(settings.block && window.wp?.data);
	const editorStore = () => window.wp.data.select("core/editor");
	const editorActions = () => window.wp.data.dispatch("core/editor");

	if (block) {
		window.wp.data.dispatch("core/preferences")?.setDefaults("core/edit-post", { metaBoxesMainIsOpen: true });
	}

	const text = settings.text;
	const find = (selector, root = document) => root.querySelector(selector);
	const findAll = (selector, root = document) => [...root.querySelectorAll(selector)];
	const format = (sentence, value) => sentence.replace("%s", value);
	const checked = (name) => find(`input[name="${name}"]:checked`)?.value;
	const currentType = () => (checked("fmovie_type") === "tv" ? "tv" : "movie");

	const element = (tag, properties = {}, children = []) => {
		const node = Object.assign(document.createElement(tag), properties);

		node.append(...children);
		return node;
	};

	const setValue = (selector, value) => {
		const field = find(selector);

		if (field) {
			field.value = value;
		}
	};

	const union = (list, ids) => [...new Set([...(list ?? []), ...ids])];

	const escapeText = (value) => {
		const node = document.createElement("div");

		node.textContent = value;
		return node.innerHTML;
	};

	const syncType = () => {
		const type = currentType();
		const id = find("#fmovie-fetch-id");

		document.body.classList.toggle("fmovie-is-tv", type === "tv");
		document.body.classList.toggle("fmovie-is-movie", type === "movie");
		id.placeholder = id.dataset[type] ?? "";

		["movie", "tv"].forEach((scope) => {
			findAll(`.fmovie-field.fmovie-scope-${scope} input`).forEach((input) => {
				input.disabled = type !== scope;
			});
		});
	};

	const syncManual = () => {
		["movie", "tv"].forEach((scope) => {
			const auto = checked(`fmovie_manual_${scope}`) !== "1";

			findAll(`#fmovie-sources .fmovie-scope-${scope}`).forEach((part) => part.classList.toggle("fmovie-auto", auto));
		});
	};

	const syncTypeCategory = () => {
		if (!block) {
			return;
		}

		const type = currentType();
		const wanted = Number(settings.types?.[type]) || 0;
		const other = Number(settings.types?.[type === "tv" ? "movie" : "tv"]) || 0;
		const categories = (editorStore().getEditedPostAttribute("categories") ?? []).filter((id) => id !== other);

		if (wanted && !categories.includes(wanted)) {
			categories.push(wanted);
		}
		editorActions().editPost({ categories });
	};

	document.addEventListener("change", (event) => {
		const name = event.target.name;

		if (name === "fmovie_type") {
			syncType();
			syncTypeCategory();
		}
		if (name === "fmovie_manual_movie" || name === "fmovie_manual_tv") {
			syncManual();
		}
	});

	const setContent = (overview) => {
		const editor = window.tinymce?.get("content");

		if (editor && !editor.isHidden()) {
			editor.setContent(overview);
			editor.save();
		}
		setValue("#content", overview);
		setValue("#excerpt", overview);
	};

	const setTerms = (taxonomy, names) => {
		const box = document.getElementById(taxonomy);

		if (!box?.classList.contains("tagsdiv") || !names.length) {
			return;
		}

		find(".the-tags", box).value = names.join(",");
		window.tagBox?.quickClicks(box);
	};

	const setGenres = (ids, names) => {
		const pending = find("#fmovie-new-genres");
		const missing = [];

		pending.replaceChildren();
		ids.forEach((id) => {
			const box = find(`#in-category-${id}`);

			if (box) {
				box.checked = true;
				return;
			}
			missing.push(names[id] ?? String(id));
			pending.append(element("input", { type: "hidden", name: "post_category[]", value: String(id) }));
		});

		if (missing.length) {
			pending.append(`+ ${missing.join(", ")}`);
		}
	};

	const fillBlock = (title) => {
		const ids = title.ids ?? { categories: [], terms: {} };
		const edits = {
			title: title.title,
			excerpt: title.overview,
			categories: union(editorStore().getEditedPostAttribute("categories"), ids.categories ?? []),
		};

		Object.entries(ids.terms ?? {}).forEach(([taxonomy, list]) => {
			const base = settings.bases?.[taxonomy];

			if (base && list.length) {
				edits[base] = union(editorStore().getEditedPostAttribute(base), list);
			}
		});

		if (title.featured) {
			edits.featured_media = title.featured.id;
		}

		editorActions().editPost(edits);
		editorActions().resetEditorBlocks(
			title.overview ? [window.wp.blocks.createBlock("core/paragraph", { content: escapeText(title.overview) })] : [],
		);
		syncTypeCategory();
	};

	const fill = (title) => {
		Object.entries(title.meta).forEach(([key, value]) => setValue(`#fmovie-meta-${key}`, value));

		if (block) {
			fillBlock(title);
			return;
		}

		const name = find("#title");

		name.value = title.title;
		name.dispatchEvent(new Event("input", { bubbles: true }));
		find("#title-prompt-text")?.classList.add("screen-reader-text");
		setContent(title.overview);

		Object.entries(title.terms).forEach(([taxonomy, names]) => setTerms(taxonomy, names));
		setGenres(title.ids?.categories ?? [], title.ids?.names ?? {});

		const thumbnail = find("#postimagediv .inside");

		if (title.featured && thumbnail) {
			thumbnail.innerHTML = title.featured.html;
		}
	};

	const status = find("#fmovie-fetch-status");

	const setStatus = (state, message) => {
		status.classList.remove("is-ok", "is-error");
		if (state) {
			status.classList.add(state);
		}
		status.textContent = message;
	};

	const fetchTitle = async () => {
		const button = find("#fmovie-fetch-button");
		const spinner = find("#fmovie-fetch .spinner");
		let failure = text.failed;

		button.disabled = true;
		spinner.classList.add("is-active");
		setStatus("", text.fetching);

		try {
			const response = await fetch(settings.ajaxUrl, {
				method: "POST",
				credentials: "same-origin",
				body: new URLSearchParams({
					action: "fmovie_editor_fetch",
					nonce: settings.nonce,
					type: currentType(),
					id: find("#fmovie-fetch-id").value,
					block: block ? "1" : "",
					post: find("#post_ID")?.value ?? (block ? String(editorStore().getCurrentPostId()) : ""),
				}),
			});
			const result = await response.json();

			if (!response.ok || !result.success) {
				failure = typeof result.data === "string" && result.data ? result.data : text.failed;
				throw new Error(failure);
			}
			fill(result.data);
			setStatus("is-ok", format(text.fetched, result.data.title));
		} catch {
			setStatus("is-error", failure);
		} finally {
			button.disabled = false;
			spinner.classList.remove("is-active");
		}
	};

	find("#fmovie-fetch-button")?.addEventListener("click", fetchTitle);
	find("#fmovie-fetch-id")?.addEventListener("keydown", (event) => {
		if (event.key === "Enter") {
			event.preventDefault();
			fetchTitle();
		}
	});

	const sources = find("#fmovie-sources");
	const servers = find(".fmovie-servers tbody");
	const seasons = find(".fmovie-seasons");

	const input = (type, className, properties = {}) => element("input", { type, className, ...properties });

	const removeButton = () =>
		element("button", {
			type: "button",
			className: "button-link button-link-delete fmovie-remove",
			textContent: text.remove,
		});

	const serverRow = (server = {}) =>
		element("tr", {}, [
			element("td", { className: "col-host" }, [
				input("text", "host", { placeholder: text.host, value: server.host ?? "" }),
			]),
			element("td", {}, [input("url", "url", { placeholder: text.url, value: server.url ?? "" })]),
			element("td", { className: "col-remove" }, [removeButton()]),
		]);

	const episodeRow = (number, links = []) => {
		const fields = element("div", { className: "links" });

		for (let index = 0; index < 3; index++) {
			const link = links[index];

			fields.append(
				input("url", "url", { placeholder: format(text.link, index + 1), value: link?.url ?? "" }),
				input("text", "host", { value: link ? (link.host ?? "") : format(text.server, index + 1) }),
			);
		}

		return element("tr", { className: "fmovie-episode" }, [
			element("td", { className: "col-number" }, [
				`${text.episode} `,
				input("number", "number", { min: "1", value: number }),
			]),
			element("td", {}, [fields]),
			element("td", { className: "col-remove" }, [removeButton()]),
		]);
	};

	const seasonBlock = (number, episodes) =>
		element("div", { className: "fmovie-season" }, [
			element("header", {}, [
				`${text.season} `,
				input("number", "number", { min: "1", value: number }),
				removeButton(),
			]),
			element("table", {}, [
				element(
					"tbody",
					{},
					Object.entries(episodes).map(([episode, links]) => episodeRow(episode, links)),
				),
			]),
			element("footer", {}, [
				element("button", { type: "button", className: "button fmovie-add-episode", textContent: text.addEpisode }),
			]),
		]);

	const nextNumber = (inputs) => Math.max(0, ...inputs.map((field) => Number.parseInt(field.value, 10) || 0)) + 1;

	const serialize = () => {
		const data = { servers: [], episodes: {} };

		findAll("tr", servers).forEach((row) => {
			const url = find(".url", row).value.trim();

			if (url) {
				data.servers.push({ host: find(".host", row).value.trim(), url });
			}
		});

		findAll(".fmovie-season", seasons).forEach((block) => {
			const season = Number.parseInt(find("header .number", block).value, 10);

			findAll(".fmovie-episode", block).forEach((row) => {
				const episode = Number.parseInt(find(".col-number .number", row).value, 10);
				const links = findAll(".url", row)
					.filter((url) => url.value.trim())
					.map((url) => ({ host: url.nextElementSibling.value.trim(), url: url.value.trim() }));

				if (season && episode && links.length) {
					data.episodes[season] ??= {};
					data.episodes[season][episode] = links;
				}
			});
		});

		find("#fmovie-sources-data").value = JSON.stringify(data);
	};

	if (sources && servers && seasons) {
		servers.append(...Object.values(settings.servers ?? {}).map(serverRow));
		seasons.append(
			...Object.entries(settings.episodes ?? {}).map(([season, episodes]) => seasonBlock(season, episodes)),
		);

		find("#fmovie-add-server").addEventListener("click", () => servers.append(serverRow()));
		find("#fmovie-add-season").addEventListener("click", () => {
			seasons.append(seasonBlock(nextNumber(findAll("header .number", seasons)), { 1: [] }));
		});

		sources.addEventListener("click", (event) => {
			const add = event.target.closest(".fmovie-add-episode");
			const remove = event.target.closest(".fmovie-remove");

			if (add) {
				const season = add.closest(".fmovie-season");

				find("tbody", season).append(episodeRow(nextNumber(findAll(".col-number .number", season))));
			}
			if (remove) {
				(remove.closest("tr") ?? remove.closest(".fmovie-season")).remove();
			}
			serialize();
		});
		sources.addEventListener("input", serialize);
		document.getElementById("post")?.addEventListener("submit", serialize);
		serialize();
	}

	syncType();
	syncManual();
})();
