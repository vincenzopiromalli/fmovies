(() => {
	"use strict";

	const settings = window.FMovieWatch ?? {};
	const find = (selector, root = document) => root.querySelector(selector);
	const findAll = (selector, root = document) => [...root.querySelectorAll(selector)];

	const on = (type, selector, handler) => {
		document.documentElement.addEventListener(type, (event) => {
			const target = event.target instanceof Element ? event.target.closest(selector) : null;

			if (target) {
				handler(event, target);
			}
		});
	};

	const send = (data) =>
		fetch(settings.ajaxUrl, { method: "POST", body: new URLSearchParams(data), credentials: "same-origin" });

	const element = (tag, properties = {}, children = []) => {
		const node = Object.assign(document.createElement(tag), properties);

		node.append(...children);
		return node;
	};

	const scrollTo = (target) => target?.scrollIntoView({ behavior: "smooth", block: "start" });

	const tv = settings.tv;
	const current = { season: 1, episode: 1 };
	let started = false;

	const sourceUrl = (server) =>
		(server.dataset.url ?? "").replace("{season}", current.season).replace("{episode}", current.episode);

	const play = (server) => {
		const servers = findAll("#servers .server");
		const frame = find("#player .player-frame");

		server = server ?? servers.find((item) => item.classList.contains("active")) ?? servers[0];
		if (!server || !frame) {
			return;
		}

		started = true;
		servers.forEach((item) => item.classList.toggle("active", item === server));
		find("#play").hidden = true;
		find("#player-wrapper").classList.remove("no-player");
		frame.src = sourceUrl(server);
		frame.style.display = "block";
	};

	on("click", "#play", (event) => {
		event.preventDefault();
		play();
	});
	on("click", "#servers .server", (event, server) => {
		event.preventDefault();
		play(server);
		scrollTo(find("#player"));
	});
	on("click", "#episodes.movie .episodes a", (event) => {
		event.preventDefault();
		scrollTo(find("#player"));
	});

	if (tv && find("#episodes.tv")) {
		const episodes = find("#episodes .episodes");
		const seasonMenu = find("#seasons .dropdown-menu");
		const seasonButton = find("#seasons > button");
		const counter = find("#episodes .counter");
		const serverList = find("#servers .servers");
		const automaticServers = serverList.innerHTML;
		const memoryKey = `lastSelectedEpisode_${window.location.pathname}`;

		const remember = () => {
			try {
				localStorage.setItem(memoryKey, JSON.stringify(current));
			} catch {
				return;
			}
		};

		const remembered = () => {
			try {
				const saved = JSON.parse(localStorage.getItem(memoryKey));

				if (saved?.season && saved?.episode) {
					return { season: Number.parseInt(saved.season, 10), episode: Number.parseInt(saved.episode, 10) };
				}
			} catch {
				return { season: 1, episode: 1 };
			}

			return { season: 1, episode: 1 };
		};

		const renderServers = () => {
			const links = tv.links?.[current.season]?.[current.episode] ?? [];

			if (links.length) {
				serverList.replaceChildren(
					...links.map((link, index) => {
						const server = element("li", { className: "server" }, [
							element("span", { textContent: link.host || `Server ${index + 1}` }),
							" ",
							element("i", { className: "bi bi-hdd-stack" }),
						]);

						server.dataset.url = link.url;
						return server;
					}),
				);
			} else {
				serverList.innerHTML = automaticServers;
			}

			findAll(".server", serverList).forEach((server, index) => server.classList.toggle("active", index === 0));
		};

		const selectEpisode = (episode, start) => {
			current.episode = episode;

			findAll("a", episodes).forEach((link) => {
				link.classList.toggle("active", Number(link.dataset.episode) === episode);
			});
			counter.value = episode;

			remember();
			renderServers();

			if (start || started) {
				play();
			}
		};

		const renderSeason = (data) => {
			current.season = data.season;

			const status = find(".stato");

			if (status) {
				status.textContent = data.status;
			}

			seasonMenu.replaceChildren(
				...data.seasons.map((number) => {
					const link = element("a", {
						className: `dropdown-item season-item${number === data.season ? " active" : ""}`,
						href: "#",
						textContent: `${tv.season} ${number}`,
					});

					link.dataset.season = number;
					return link;
				}),
			);
			seasonButton.replaceChildren(
				element("i", { className: "bi bi-file-play-fill" }),
				" ",
				element("span", { className: "season-view", textContent: `${tv.season} ${data.season}` }),
			);

			episodes.replaceChildren(
				...data.episodes.map((episode) => {
					const label = `${tv.episode} ${episode.number}`;
					const link = element("a", { href: "#" }, [
						element("span", { className: "num", textContent: label }),
						"  ",
						element("span", { textContent: episode.name || label }),
					]);

					link.dataset.episode = episode.number;
					return element("li", {}, [link]);
				}),
			);
		};

		const readSeason = async (base, season) => {
			try {
				const response = await fetch(base + season);

				return response.ok ? await response.json() : null;
			} catch {
				return null;
			}
		};

		const loadSeason = async (season, episode, start) => {
			const data = (await readSeason(tv.endpoint, season)) ?? (await readSeason(tv.fallback, season));

			if (!data) {
				return;
			}

			const numbers = data.episodes.map((item) => item.number);

			renderSeason(data);
			if (numbers.length) {
				selectEpisode(numbers.includes(episode) ? episode : numbers[0], start);
			}
		};

		seasonMenu.addEventListener("click", (event) => {
			const link = event.target.closest("a");

			event.preventDefault();
			if (link) {
				loadSeason(Number(link.dataset.season), 1, false);
			}
		});

		episodes.addEventListener("click", (event) => {
			const link = event.target.closest("a");

			event.preventDefault();
			if (link) {
				selectEpisode(Number(link.dataset.episode), true);
			}
		});

		const goToEpisode = () => {
			const episode = Number.parseInt(counter.value, 10);

			if (find(`a[data-episode="${episode}"]`, episodes)) {
				selectEpisode(episode, true);
			}
		};

		counter.addEventListener("change", goToEpisode);
		counter.form.addEventListener("submit", (event) => {
			event.preventDefault();
			goToEpisode();
		});

		const last = remembered();

		loadSeason(last.season, last.episode, false);
	}

	const paintStars = (box, value) => {
		const full = Math.floor(value);
		const half = value - full >= 0.5;

		findAll(".stars > *", box).forEach((star, index) => {
			let icon = "bi-star";

			if (index < full) {
				icon = "bi-star-fill";
			} else if (index === full && half) {
				icon = "bi-star-half";
			}
			star.className = `bi ${icon}`;
		});
	};

	const average = (box) => Number(box.dataset.average) || 0;

	on("mouseover", ".user-rating.open button", (event, star) => {
		paintStars(star.closest(".user-rating"), Number(star.value));
	});
	on("mouseout", ".user-rating.open", (event, box) => {
		if (!box.contains(event.relatedTarget)) {
			paintStars(box, average(box));
		}
	});
	on("click", ".user-rating.open button", async (event, star) => {
		const box = star.closest(".user-rating");

		box.classList.remove("open");

		try {
			const response = await send({
				action: "fmovies_rating_save",
				post_id: box.dataset.id,
				rating: star.value,
				fmovies_nonce: box.dataset.nonce,
			});
			const result = await response.json();

			if (response.ok && result.success) {
				box.outerHTML = result.data.html;
				return;
			}
			if (response.status !== 409) {
				box.classList.add("open");
			}
		} catch {
			box.classList.add("open");
		}
		paintStars(box, average(box));
	});

	const REPORT_KEY = "fmovie_report_until";
	const reportBox = find("#report-video");

	const reportLeft = () => {
		try {
			return Math.max(0, Number(localStorage.getItem(REPORT_KEY)) - Date.now());
		} catch {
			return 0;
		}
	};

	const reportPause = (milliseconds) => {
		try {
			localStorage.setItem(REPORT_KEY, String(Date.now() + milliseconds));
		} catch {
			return;
		}
	};

	const reportState = (state, text = "") => {
		const box = find(".wprc-content", reportBox);
		const form = state === "form";

		findAll(".description, .modal-header, .wprc-form", box).forEach((part) => {
			part.hidden = !form;
		});
		find(".error", box).hidden = true;
		find(".thank-you", box).hidden = form;
		find(".thank-you-text", box).textContent = text;
		if (form) {
			find(".input-reason", box).value = "";
			find(".wprc-submit", box).disabled = true;
			find(".wprc-submit", box).hidden = false;
		}
	};

	const reportWait = (milliseconds) =>
		settings.reportWait.replace("%d", String(Math.max(1, Math.ceil(milliseconds / 60000))));

	reportBox?.addEventListener("modal:open", () => {
		const left = reportLeft();

		if (left > 0) {
			reportState("done", reportWait(left));
		} else {
			reportState("form");
		}
	});

	on("change", "#report-video .input-reason", (event, select) => {
		find("#report-video .wprc-submit").disabled = !select.value;
	});
	on("click", "#report-video [data-hide-error]", (event, button) => {
		button.closest(".error").hidden = true;
	});
	on("click", "#report-video .wprc-submit", async (event, button) => {
		const box = button.closest(".wprc-content");
		const error = find(".error", box);
		const loader = find(".loading", box);
		let message = "";
		let response = null;

		button.disabled = true;
		button.hidden = true;
		error.hidden = true;
		loader.hidden = false;

		try {
			response = await send({
				action: "fmovie_report",
				token: settings.reportToken,
				id: find(".post-id", box).value,
				reason: find(".input-reason", box).value,
			});
			if (!response.ok) {
				message = (await response.json()).data ?? "";
			}
		} catch {
			response = null;
		}

		loader.hidden = true;
		if (response?.ok) {
			reportPause(settings.reportPause * 1000);
			reportState("done", settings.reportThank);
			setTimeout(() => document.dispatchEvent(new CustomEvent("modal:hide")), 1000);
			return;
		}

		if (response?.status === 429) {
			const wait = Number(response.headers.get("Retry-After")) * 1000;

			reportPause(wait || settings.reportPause * 1000);
			reportState("done", reportWait(reportLeft()));
			return;
		}

		if (typeof message === "string" && message) {
			find(".error-text", box).textContent = message;
		}
		error.hidden = false;
		button.disabled = false;
		button.hidden = false;
	});

	const trailer = find("#modal .embed-responsive-item");

	if (trailer) {
		find("#modal").addEventListener("modal:open", () => {
			trailer.src = trailer.dataset.src;
		});
		find("#modal").addEventListener("modal:close", () => {
			trailer.removeAttribute("src");
		});
	}

	on("click", "[data-go]", () => scrollTo(find("section#comment") ?? find("#comments")));

	const LIGHT_PARTS = ".item.light, #overlay, #body, #player";

	on("click", ".item.light", (event) => {
		event.preventDefault();
		findAll(LIGHT_PARTS).forEach((part) => part.classList.toggle("active"));
		scrollTo(find("#player"));
	});
	on("click", "#overlay", () => {
		findAll(LIGHT_PARTS).forEach((part) => part.classList.remove("active"));
	});

	const firstView = (key) => {
		try {
			if (sessionStorage.getItem(key)) {
				return false;
			}
			sessionStorage.setItem(key, "1");
		} catch {
			return true;
		}

		return true;
	};

	const countView = () => {
		if (!settings.countView || !settings.postId || !firstView(`fmovie_viewed_${settings.postId}`)) {
			return;
		}

		const data = new FormData();

		data.append("action", "fmovie_view");
		data.append("id", settings.postId);
		if (!navigator.sendBeacon?.(settings.ajaxUrl, data)) {
			send({ action: "fmovie_view", id: settings.postId });
		}
	};

	countView();
})();
