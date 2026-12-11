(() => {
	"use strict";

	const KEY = "favorite_movies";
	const TIME_KEY = "favorite_movies_time";
	const BUTTONS = "#controls .bookmark, .item .bookmark, .hover-card .bookmark";
	const DAY = 86400000;
	const settings = window.Favorites;
	const page = document.getElementById("page-favorites");
	const none = document.querySelector(".fav-none");
	const count = document.querySelector(".fav-count");
	const clear = document.querySelector(".fav-clear");
	const filters = { time: "all", type: "all" };

	if (!settings) {
		return;
	}

	const load = (key, fallback, valid) => {
		try {
			const value = JSON.parse(localStorage.getItem(key));

			return valid(value) ? value : fallback;
		} catch {
			return fallback;
		}
	};

	const store = (key, value) => {
		try {
			localStorage.setItem(key, JSON.stringify(value));
		} catch {
			return;
		}
	};

	const read = () => load(KEY, [], Array.isArray);
	const readTimes = () =>
		load(TIME_KEY, {}, (value) => value !== null && typeof value === "object" && !Array.isArray(value));

	const add = (id) => {
		const list = read();
		const times = readTimes();

		if (!list.includes(id)) {
			list.push(id);
		}
		times[id] = Date.now();
		store(KEY, list);
		store(TIME_KEY, times);
	};

	const remove = (id) => {
		const times = readTimes();

		delete times[id];
		store(
			KEY,
			read().filter((saved) => saved !== id),
		);
		store(TIME_KEY, times);
	};

	const paint = () => {
		const list = read();

		document.querySelectorAll(BUTTONS).forEach((button) => {
			const saved = list.includes(button.dataset.id);

			button.classList.toggle("active", saved);
			button.classList.toggle("inactive", !saved);
			button.textContent = saved ? settings.text.remove : settings.text.add;
		});
	};

	const cards = () => (page ? [...page.querySelectorAll(".item[data-id]")] : []);

	const showEmpty = () => {
		page.className = "alert alert-dark p-5 m-5";
		page.textContent = settings.text.empty;
		none.hidden = true;
		count.textContent = "";
		clear.disabled = true;
	};

	const since = () => {
		const now = Date.now();

		return {
			all: -Infinity,
			day: new Date().setHours(0, 0, 0, 0),
			week: now - 7 * DAY,
			month: now - 30 * DAY,
		}[filters.time];
	};

	const applyFilters = () => {
		const items = cards();
		const times = readTimes();
		const from = since();
		let shown = 0;

		if (!items.length) {
			showEmpty();
			return;
		}
		items.forEach((item) => {
			const visible =
				(times[item.dataset.id] ?? 0) >= from && (filters.type === "all" || item.dataset.type === filters.type);

			item.hidden = !visible;
			shown += visible ? 1 : 0;
		});
		none.hidden = shown > 0;
		count.textContent = settings.text.count.replace("%d", String(shown));
		clear.disabled = false;
	};

	const newestFirst = (ids) => {
		const times = readTimes();

		return ids
			.map((id, index) => [id, times[id] ?? 0, index])
			.sort((a, b) => b[1] - a[1] || b[2] - a[2])
			.map(([id]) => id);
	};

	const loadPage = async () => {
		const ids = read();

		if (!ids.length) {
			showEmpty();
			return;
		}

		const data = new URLSearchParams({ action: "fmovie_favorites" });

		newestFirst(ids).forEach((id) => data.append("ids[]", id));

		try {
			const response = await fetch(settings.ajaxUrl, { method: "POST", body: data, credentials: "same-origin" });
			const html = response.ok ? (await response.text()).trim() : "";

			if (!response.ok) {
				throw new Error(response.statusText);
			}
			if (html === "") {
				showEmpty();
				return;
			}
			page.innerHTML = `${html}<div class="clearfix"></div>`;
			paint();
			applyFilters();
		} catch {
			const failed = document.createElement("h3");

			failed.className = "alert alert-danger";
			failed.textContent = settings.text.failed;
			page.replaceChildren(failed);
		}
	};

	const dropCard = (id) => {
		cards()
			.filter((item) => item.dataset.id === id)
			.forEach((item) => item.remove());
		applyFilters();
	};

	document.documentElement.addEventListener("click", (event) => {
		const tab = event.target.closest(".fav-filter .tab");
		const unfav = event.target.closest(".unfav");
		const button = event.target.closest(BUTTONS);

		if (tab) {
			filters[tab.parentElement.dataset.filter] = tab.dataset.value;
			applyFilters();
			return;
		}

		if (unfav) {
			event.preventDefault();
			remove(unfav.dataset.id);
			paint();
			dropCard(unfav.dataset.id);
			return;
		}

		if (event.target.closest(".fav-clear")) {
			if (window.confirm(settings.text.confirm)) {
				store(KEY, []);
				store(TIME_KEY, {});
				paint();
				showEmpty();
			}
			return;
		}

		if (!button) {
			return;
		}

		event.preventDefault();
		if (read().includes(button.dataset.id)) {
			remove(button.dataset.id);
			if (page) {
				dropCard(button.dataset.id);
			}
		} else {
			add(button.dataset.id);
		}
		paint();
	});

	paint();
	if (page) {
		loadPage();
	}
})();
