(function () {
	"use strict";

	const wrap = document.querySelector(".fmovie-servers");
	if (!wrap) {
		return;
	}

	const list = wrap.querySelector(".fmovie-server-list");
	const empty = wrap.querySelector(".fmovie-server-empty");
	const template = wrap.querySelector(".fmovie-server-template");
	const name = wrap.dataset.name;

	function renumber() {
		const rows = list.querySelectorAll(".fmovie-server");
		rows.forEach((row, index) => {
			row.querySelectorAll("input").forEach((input) => {
				input.name = input.name.replace(new RegExp("^" + name + "\\[\\d+\\]"), name + "[" + index + "]");
			});
		});
		if (empty) {
			empty.hidden = rows.length > 0;
		}
	}

	wrap.addEventListener("click", (event) => {
		const add = event.target.closest(".fmovie-server-add");
		if (add) {
			event.preventDefault();
			const row = template.content.firstElementChild.cloneNode(true);
			row.querySelectorAll("input").forEach((input) => {
				input.value = "";
			});
			list.appendChild(row);
			renumber();
			const first = row.querySelector("input");
			if (first) {
				first.focus();
			}
			return;
		}

		const remove = event.target.closest(".fmovie-server-remove");
		if (remove) {
			event.preventDefault();
			const row = remove.closest(".fmovie-server");
			if (row) {
				row.remove();
				renumber();
			}
		}
	});

	renumber();
})();
