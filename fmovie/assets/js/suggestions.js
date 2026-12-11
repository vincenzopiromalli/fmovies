(() => {
	"use strict";

	const settings = window.Suggestions;
	const inputs = [...document.querySelectorAll('input[name="s"]')];
	let timer = 0;
	let lastKeyword = "";

	if (!settings || !inputs.length) {
		return;
	}

	const area = () => document.querySelector(settings.area);

	const element = (tag, properties = {}, children = []) => {
		const node = Object.assign(document.createElement(tag), properties);

		node.append(...children);
		return node;
	};

	const show = (visible) => {
		const box = area();

		if (box) {
			box.style.display = visible ? "block" : "none";
		}
	};

	const titleItem = (title) => {
		const image = element("img", { src: title.poster || settings.noImage, alt: "" });
		const meta = element("div", { className: "meta" }, [
			element("span", { className: "dot", textContent: title.type }),
			" ",
			element("span", { className: "dot" }, [element("i", { className: "bi bi-star-fill" }), ` ${title.rating} `]),
		]);

		image.addEventListener(
			"error",
			() => {
				image.src = settings.noImage;
			},
			{ once: true },
		);
		if (title.year) {
			meta.append(element("span", { className: "dot", textContent: title.year }));
		}

		return element("a", { className: "item", href: title.url }, [
			element("div", { className: "poster" }, [element("div", {}, [image])]),
			element("div", { className: "info" }, [element("div", { className: "name", textContent: title.title }), meta]),
		]);
	};

	const render = (titles, form) => {
		const box = area();

		if (!box || !titles.length) {
			show(false);
			return;
		}

		const more = element("a", { className: "btn btn-lg w-100 btn-primary", href: "#" }, [
			element("i", { className: "bi bi-arrow-up-right-circle-fill" }),
			` ${settings.more}`,
		]);

		more.addEventListener("click", (event) => {
			event.preventDefault();
			form.submit();
		});
		box.replaceChildren(
			element("div", { className: "scaff head-popup items" }, titles.map(titleItem)),
			element("div", { className: "foot" }, [more]),
		);
		show(true);
	};

	const suggest = async (input) => {
		const keyword = input.value.trim();

		if (keyword.length < settings.minLength) {
			lastKeyword = "";
			show(false);
			return;
		}
		if (keyword === lastKeyword) {
			show(true);
			return;
		}
		lastKeyword = keyword;

		try {
			const url = new URL(settings.api, window.location.href);

			url.searchParams.set("keyword", keyword);

			const response = await fetch(url);
			const titles = response.ok ? await response.json() : [];

			if (keyword === lastKeyword) {
				render(Array.isArray(titles) ? titles : [], input.form);
			}
		} catch {
			show(false);
		}
	};

	inputs.forEach((input) => {
		input.addEventListener("input", () => {
			clearTimeout(timer);
			timer = setTimeout(() => suggest(input), 500);
		});
	});

	document.documentElement.addEventListener("click", (event) => {
		const inField = event.target.closest('input[name="s"]') !== null;

		show(inField && area()?.childElementCount > 0);
	});
})();
