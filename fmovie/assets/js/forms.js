(() => {
	"use strict";

	const STATES = ["init", "submitting", "sent", "invalid", "wait", "spam", "failed"];
	const FALLBACK = "There was an error trying to send your message. Please try again later.";

	const setState = (form, state) => {
		STATES.forEach((name) => form.classList.toggle(name, name === state));
	};

	const clearErrors = (form) => {
		form.querySelectorAll(".form-tip").forEach((tip) => tip.remove());
		form.querySelectorAll(".has-error").forEach((field) => field.classList.remove("has-error"));
	};

	const showErrors = (form, errors = {}) => {
		Object.entries(errors).forEach(([name, message]) => {
			const field = form.elements[name];

			if (!field) {
				return;
			}

			const tip = document.createElement("span");

			tip.className = "form-tip";
			tip.textContent = message;
			field.classList.add("has-error");
			field.after(tip);
		});
	};

	const finish = (form, result) => {
		const token = form.elements.fmovie_token.value;

		clearErrors(form);
		showErrors(form, result.errors);
		form.querySelector(".form-response").textContent = result.message || FALLBACK;
		setState(form, result.status || "failed");

		if (result.status === "sent") {
			form.reset();
			form.elements.fmovie_token.value = token;
		}
	};

	document.querySelectorAll(".fmovie-form form").forEach((form) => {
		form.addEventListener("submit", async (event) => {
			const button = form.querySelector('[type="submit"]');

			event.preventDefault();
			if (form.classList.contains("submitting")) {
				return;
			}

			const data = new FormData(form);

			data.append("action", "fmovie_form");
			setState(form, "submitting");
			button.disabled = true;

			try {
				const response = await fetch(form.dataset.ajax, { method: "POST", body: data, credentials: "same-origin" });

				finish(form, await response.json());
			} catch {
				finish(form, { status: "failed" });
			}
			button.disabled = false;
		});
	});
})();
