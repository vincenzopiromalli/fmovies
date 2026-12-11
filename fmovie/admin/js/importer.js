(() => {
	"use strict";

	const settings = window.FMovieImporter;
	const root = document.querySelector(".fmovie-importer");

	if (!settings || !root) {
		return;
	}

	const text = settings.text;
	const type = root.dataset.type;
	const options = settings.types[type];
	const find = (selector, scope = root) => scope.querySelector(selector);
	const findAll = (selector, scope = root) => [...scope.querySelectorAll(selector)];
	const form = find(".toolbar");
	const grid = find(".grid");
	const pager = find(".pager");
	const message = find(".message");
	const bulk = find(".bulk");
	const progress = find(".progress");
	const spinner = find(".spinner", form);
	const field = (name) => form.elements[name];
	const PENDING = ".title:not(.is-imported)";
	let page = 1;
	let totalPages = 1;

	const format = (sentence, ...values) => sentence.replace(/%(\d)\$s/g, (match, index) => values[index - 1]);

	const element = (tag, properties = {}, children = []) => {
		const node = Object.assign(document.createElement(tag), properties);

		node.append(...children);
		return node;
	};

	const fillSelect = (name, choices, first = "") => {
		const entries = Object.entries(choices);

		if (first) {
			entries.unshift(["", first]);
		}
		field(name).replaceChildren(...entries.map(([value, label]) => element("option", { value, textContent: label })));
	};

	const syncControls = () => {
		const mode = field("mode").value;

		field("query").hidden = mode !== "search";
		field("query").required = mode === "search";
		["year", "sort", "genre"].forEach((name) => {
			field(name).hidden = mode !== "discover";
		});
	};

	const request = async (action, data) => {
		const response = await fetch(settings.ajaxUrl, {
			method: "POST",
			credentials: "same-origin",
			body: new URLSearchParams({ action, nonce: settings.nonce, type, ...data }),
		});
		const result = await response.json().catch(() => null);

		return {
			ok: response.ok && Boolean(result?.success),
			status: response.status,
			data: result?.data,
			error: typeof result?.data === "string" && result.data ? result.data : text.failed,
		};
	};

	const showMessage = (sentence, kind = "") => {
		message.replaceChildren();
		if (sentence) {
			message.append(
				element("div", { className: `notice inline notice-${kind}` }, [element("p", { textContent: sentence })]),
			);
		}
	};

	const markImported = (card) => {
		card.classList.remove("is-busy", "is-failed");
		card.classList.add("is-imported");
		card.disabled = true;
		find(".state", card).textContent = text.imported;
	};

	const card = (title) => {
		const label = title.title + (title.year ? ` (${title.year})` : "");
		const button = element("button", { type: "button", className: "title", title: label }, [
			element("img", { src: title.poster, alt: "", loading: "lazy" }),
			element("span", { className: "name", textContent: label }),
			element("span", { className: "state" }),
		]);

		button.dataset.id = title.id;
		if (title.post_id) {
			markImported(button);
		}
		return button;
	};

	const load = async (target) => {
		page = target;
		spinner.classList.add("is-active");
		showMessage("");

		try {
			const result = await request("fmovie_importer_list", {
				mode: field("mode").value,
				query: field("query").value,
				year: field("year").value,
				sort: field("sort").value,
				genre: field("genre").value,
				page,
			});

			if (!result.ok) {
				showMessage(result.error, "error");
				return;
			}

			const list = result.data;

			totalPages = list.total_pages;
			grid.replaceChildren(...list.results.map(card));
			if (!list.results.length) {
				showMessage(text.empty, "warning");
			}

			pager.hidden = !list.results.length;
			find(".summary", pager).textContent = format(text.summary, list.page, list.total_pages, list.total_results);
			find(".back", pager).disabled = list.page <= 1;
			find(".next", pager).disabled = list.page >= list.total_pages;
			bulk.hidden = !find(PENDING, grid);
			progress.textContent = "";
			window.scrollTo(0, 0);
		} catch {
			showMessage(text.failed, "error");
		} finally {
			spinner.classList.remove("is-active");
		}
	};

	const importTitle = async (button) => {
		if (button.matches(".is-imported, .is-busy")) {
			return false;
		}

		button.classList.remove("is-failed");
		button.classList.add("is-busy");
		find(".state", button).textContent = "…";

		const result = await request("fmovie_importer_add", { id: button.dataset.id }).catch(() => ({
			ok: false,
			error: text.failed,
		}));

		if (result.ok || result.status === 409) {
			markImported(button);
			return result.ok;
		}

		button.classList.remove("is-busy");
		button.classList.add("is-failed");
		find(".state", button).textContent = result.error;
		return false;
	};

	const importAll = async () => {
		const queue = findAll(PENDING, grid);
		let imported = 0;

		bulk.disabled = true;
		for (const [index, button] of queue.entries()) {
			progress.textContent = format(text.progress, index + 1, queue.length);
			imported += (await importTitle(button)) ? 1 : 0;
		}
		progress.textContent = format(text.done, imported, queue.length - imported);
		bulk.disabled = false;
		bulk.hidden = !find(PENDING, grid);
	};

	fillSelect("mode", options.modes);
	fillSelect("sort", options.sorts);
	fillSelect("genre", options.genres, field("genre").getAttribute("aria-label"));
	field("year").value = settings.year;
	syncControls();

	field("mode").addEventListener("change", () => {
		syncControls();
		if (field("mode").value !== "search") {
			load(1);
		}
	});
	form.addEventListener("submit", (event) => {
		event.preventDefault();
		load(1);
	});
	grid.addEventListener("click", (event) => {
		const button = event.target.closest(".title");

		if (button) {
			importTitle(button);
		}
	});
	bulk.addEventListener("click", importAll);
	find(".back", pager).addEventListener("click", () => load(Math.max(1, page - 1)));
	find(".next", pager).addEventListener("click", () => load(Math.min(totalPages, page + 1)));

	field("query").focus();
})();
