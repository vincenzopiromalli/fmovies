(() => {
	"use strict";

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

	const SLIDE_SIDES = ["height", "paddingTop", "paddingBottom", "marginTop", "marginBottom"];
	const closing = new WeakSet();

	const slide = (element, open, duration = 200) => {
		const hidden = closing.has(element) || getComputedStyle(element).display === "none";

		open = open ?? hidden;
		if (open !== hidden) {
			return;
		}

		element.getAnimations().forEach((animation) => animation.cancel());
		closing.delete(element);
		element.style.display = "block";

		const style = getComputedStyle(element);
		const full = Object.fromEntries(SLIDE_SIDES.map((side) => [side, style[side]]));
		const none = Object.fromEntries(SLIDE_SIDES.map((side) => [side, "0px"]));
		const animation = element.animate(open ? [none, full] : [full, none], { duration, easing: "ease" });

		element.style.overflow = "hidden";
		if (!open) {
			closing.add(element);
		}
		animation.onfinish = () => {
			element.style.overflow = "";
			if (closing.delete(element)) {
				element.style.display = "none";
			}
		};
	};

	let modal = null;
	let backdrop = null;

	const closeModal = () => {
		if (!modal) {
			return;
		}

		const closed = modal;
		const shade = backdrop;

		modal = null;
		backdrop = null;
		closed.classList.remove("show");
		shade.classList.remove("show");
		document.body.classList.remove("modal-open");
		closed.dispatchEvent(new CustomEvent("modal:close"));
		setTimeout(() => {
			shade.remove();
			if (modal !== closed) {
				closed.style.display = "";
			}
		}, 150);
	};

	const openModal = (target) => {
		closeModal();
		modal = target;
		backdrop = document.createElement("div");
		backdrop.className = "modal-backdrop fade";
		document.body.append(backdrop);
		document.body.classList.add("modal-open");
		modal.style.display = "block";
		modal.dispatchEvent(new CustomEvent("modal:open"));
		void modal.offsetWidth;
		modal.classList.add("show");
		backdrop.classList.add("show");
	};

	on("click", '[data-toggle="modal"]', (event, button) => {
		const target = find(button.dataset.target);

		event.preventDefault();
		if (target) {
			openModal(target);
		}
	});
	on("click", '[data-dismiss="modal"]', closeModal);
	on("click", ".modal", (event, target) => {
		if (event.target === target) {
			closeModal();
		}
	});
	document.addEventListener("modal:hide", closeModal);

	on("keydown", '[role="button"]', (event, button) => {
		if (event.target === button && (event.key === "Enter" || event.key === " ")) {
			event.preventDefault();
			button.click();
		}
	});

	on("click", '[data-toggle="collapse"]', (event, button) => {
		const target = find(button.dataset.target);

		if (target) {
			button.setAttribute("aria-expanded", String(target.classList.toggle("show")));
		}
	});

	const DROPDOWN_SPEED = 150;

	const closeDropdowns = () => {
		findAll(".dropdown.show").forEach((dropdown) => {
			dropdown.classList.remove("show");
			slide(find(".dropdown-menu", dropdown), false, DROPDOWN_SPEED);
			find('[data-toggle="dropdown"]', dropdown)?.setAttribute("aria-expanded", "false");
		});
	};

	document.documentElement.addEventListener("click", (event) => {
		const button = event.target.closest('[data-toggle="dropdown"]');

		if (!button) {
			if (!event.target.closest(".dropdown-menu.noclose")) {
				closeDropdowns();
			}
			return;
		}

		const dropdown = button.parentElement;
		const wasOpen = dropdown.classList.contains("show");

		event.preventDefault();
		closeDropdowns();
		if (!wasOpen && !button.disabled) {
			dropdown.classList.add("show");
			slide(find(".dropdown-menu", dropdown), true, DROPDOWN_SPEED);
			button.setAttribute("aria-expanded", "true");
		}
	});

	document.addEventListener("keydown", (event) => {
		if (event.key === "Escape") {
			closeDropdowns();
			closeModal();
		}
	});

	on("change", ".dropdown input[type='checkbox'], .dropdown input[type='radio']", (event, input) => {
		const dropdown = input.closest(".dropdown");
		const value = find(".value", dropdown);
		const checked = findAll("input:checked", dropdown);

		if (!value) {
			return;
		}
		if (checked.length > 1) {
			value.textContent = (value.dataset.selected ?? "%d").replace("%d", String(checked.length));
		} else if (checked.length === 1) {
			value.textContent = checked[0].nextElementSibling?.textContent ?? "";
		} else {
			value.textContent = value.dataset.placeholder ?? "";
		}
	});

	on("submit", ".fmovie-filter", (event, form) => {
		findAll("input[name]", form).forEach((input) => {
			input.disabled = !input.value;
		});
	});

	on("click", "#menu-toggler", () => slide(find("#menu")));

	document.documentElement.addEventListener("click", (event) => {
		if (!event.target.closest("#menu .menu-item-has-children")) {
			findAll("#menu .menu-item-has-children.open").forEach((item) => item.classList.remove("open"));
		}
	});

	on("click", ".menu-item-has-children > a", (event, link) => {
		const submenu = link.nextElementSibling;

		if (!submenu || getComputedStyle(submenu).position === "absolute") {
			if (link.getAttribute("href") === "#") {
				event.preventDefault();
				findAll("#menu .menu-item-has-children.open").forEach((item) => {
					if (item !== link.parentElement) {
						item.classList.remove("open");
					}
				});
				link.parentElement.classList.toggle("open");
			}
			return;
		}

		event.preventDefault();
		findAll(".sub-menu").forEach((other) => {
			if (other !== submenu) {
				slide(other, false);
			}
		});
		slide(submenu);
	});

	on("click", ".search-toggler", () => find(".search-wrap")?.classList.toggle("toggled"));

	on("click", ".tabs .tab", (event, tab) => {
		event.preventDefault();
		findAll(".tab", tab.parentElement).forEach((other) => {
			const panel = document.getElementById(other.dataset.panel);

			other.classList.toggle("active", other === tab);
			if (panel) {
				panel.hidden = other !== tab;
			}
		});
	});

	const CARD_GAP = 6;
	const CARD_MIN_WIDTH = 1024;
	const card = document.createElement("div");
	const cardBody = document.createElement("div");
	let cardOwner = null;
	let cardSource = null;
	let cardTimer = 0;

	card.className = "hover-card";
	cardBody.className = "hover-card-body";
	card.append(cardBody);

	const hideCard = () => {
		if (!cardOwner) {
			return;
		}
		card.classList.remove("show");
		cardSource.append(...cardBody.childNodes);
		cardOwner = null;
		cardSource = null;
	};

	const showCard = (item) => {
		const source = find(":scope > .hover-source", item);

		hideCard();
		if (!source) {
			return;
		}
		cardOwner = item;
		cardSource = source;
		cardBody.append(...source.childNodes);
		document.body.append(card);

		const box = item.getBoundingClientRect();
		const page = document.documentElement;
		const right = box.right + CARD_GAP;
		const left = right + card.offsetWidth <= page.clientWidth ? right : box.left - CARD_GAP - card.offsetWidth;
		const middle = box.top + (box.height - card.offsetHeight) / 2;
		const top = Math.max(0, Math.min(middle, page.clientHeight - card.offsetHeight));

		card.style.left = `${Math.max(0, left) + window.scrollX}px`;
		card.style.top = `${top + window.scrollY}px`;
		card.classList.add("show");
	};

	document.addEventListener("mouseover", (event) => {
		clearTimeout(cardTimer);
		if (window.innerWidth < CARD_MIN_WIDTH || card.contains(event.target)) {
			return;
		}

		const item = event.target.closest(".item");

		if (item && find(":scope > .hover-source", item)) {
			if (item !== cardOwner) {
				cardTimer = setTimeout(() => showCard(item), 150);
			}
		} else if (cardOwner && !cardOwner.contains(event.target)) {
			cardTimer = setTimeout(hideCard, 200);
		}
	});
	document.documentElement.addEventListener("mouseleave", hideCard);
	window.addEventListener("resize", hideCard);

	findAll(".slider").forEach((slider) => {
		const track = find(".slider-track", slider);
		const scope = slider.closest("section") ?? slider;
		const previous = find(".slider-prev", scope);
		const next = find(".slider-next", scope);
		const bar = find(".slider-bar-fill", scope);
		const progress = find(".slider-progress-fill", scope);
		const group = Number(slider.dataset.group) || 1;
		const delay = Number(slider.dataset.autoplay) || 0;
		let paused = false;

		const end = () => track.scrollWidth - track.clientWidth;

		const move = (direction) => {
			const width = track.firstElementChild?.getBoundingClientRect().width ?? track.clientWidth;
			const count = window.innerWidth >= 768 ? group : 1;

			track.scrollBy({ left: direction * width * count, behavior: "smooth" });
		};

		const update = () => {
			const at = track.scrollLeft;

			if (previous) {
				previous.disabled = at <= 1;
			}
			if (next) {
				next.disabled = at >= end() - 1;
			}
			if (bar) {
				bar.style.width = `${(track.clientWidth / track.scrollWidth) * 100}%`;
				bar.style.transform = `translateX(${(at / track.clientWidth) * 100}%)`;
			}
			if (progress) {
				progress.style.transform = `scaleX(${Math.min(1, (at + track.clientWidth) / track.scrollWidth)})`;
			}
		};

		previous?.addEventListener("click", () => move(-1));
		next?.addEventListener("click", () => move(1));
		track.addEventListener("scroll", update, { passive: true });
		window.addEventListener("resize", update);
		update();

		if (delay) {
			slider.addEventListener("mouseenter", () => {
				paused = true;
			});
			slider.addEventListener("mouseleave", () => {
				paused = false;
			});
			setInterval(() => {
				if (paused || document.hidden) {
					return;
				}
				if (track.scrollLeft >= end() - 1) {
					track.scrollTo({ left: 0, behavior: "smooth" });
				} else {
					move(1);
				}
			}, delay);
		}
	});

	const smallScreen = window.matchMedia("(max-width: 767.98px)");
	let nearbyToo = false;

	const backgrounds = new IntersectionObserver(
		(entries) => {
			entries.forEach(({ target, isIntersecting, intersectionRatio }) => {
				if (isIntersecting && (intersectionRatio > 0 || nearbyToo)) {
					const { bg, bgS } = target.dataset;

					target.style.backgroundImage = `url("${bgS && smallScreen.matches ? bgS : bg}")`;
					target.removeAttribute("data-bg");
					backgrounds.unobserve(target);
				}
			});
		},
		{ rootMargin: "300px" },
	);

	const watchBackgrounds = () => {
		findAll("[data-bg]").forEach((element) => {
			backgrounds.unobserve(element);
			backgrounds.observe(element);
		});
	};

	watchBackgrounds();

	const NEARBY_EVENTS = ["pointerdown", "keydown", "scroll", "touchstart"];

	const loadNearby = () => {
		if (!nearbyToo) {
			nearbyToo = true;
			NEARBY_EVENTS.forEach((type) => window.removeEventListener(type, loadNearby));
			watchBackgrounds();
		}
	};

	NEARBY_EVENTS.forEach((type) => window.addEventListener(type, loadNearby, { passive: true }));
	setTimeout(loadNearby, 8000);
})();
