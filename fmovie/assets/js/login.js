(() => {
	"use strict";

	const settings = window.FMovieLogin;
	const modal = document.getElementById("login_modal");
	const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	const USERNAME = /^\w+$/;
	const SWITCHES = {
		".ajaxsignin": "loginform",
		".ajaxback": "loginform",
		".ajaxsignup": "signupform",
		".ajaxlostpassword": "lostpasswordform",
	};
	const ACTIONS = {
		loginform: "fmovie_login",
		signupform: "fmovie_signup",
		lostpasswordform: "fmovie_lostpassword",
	};

	if (!settings || !modal) {
		return;
	}

	const text = settings.text;
	const forms = [...modal.querySelectorAll("form")];
	const fields = (form) => [...form.querySelectorAll("input.form-control")];

	const showForm = (id) => {
		forms.forEach((form) => {
			form.hidden = form.id !== id;
		});
	};

	const setStatus = (form, kind, message) => {
		const box = form.querySelector(".loginstatus, #signupstatus, #passstatus");

		box.className = box.className.replace(/\s*\balert(-\w+)?\b/g, "").trim();
		box.classList.add("alert", `alert-${kind}`);
		box.textContent = message;
	};

	const setFieldError = (input, message) => {
		let label = input.nextElementSibling;

		if (!label?.matches("label.text-danger")) {
			label = null;
		}
		if (!message) {
			input.classList.remove("text-danger");
			label?.remove();
			return;
		}
		if (!label) {
			label = document.createElement("label");
			label.className = "text-danger";
			input.after(label);
		}
		label.textContent = message;
		input.classList.add("text-danger");
	};

	const minLength = (count) => text.minLength.replace("%d", count);

	const checkField = (form, input) => {
		const value = input.value;

		if (value.trim() === "") {
			return text.required;
		}
		if (form.id !== "signupform") {
			return "";
		}

		switch (input.name) {
			case "username":
				if (!USERNAME.test(value)) {
					return text.username;
				}
				return value.length < 2 ? minLength(2) : "";
			case "email":
				return EMAIL.test(value.trim()) ? "" : text.email;
			case "password":
				return value.length < settings.minPassword ? minLength(settings.minPassword) : "";
			case "password2":
				return value === form.elements.password.value ? "" : text.equalTo;
			default:
				return "";
		}
	};

	const checkForm = (form) =>
		fields(form).reduce((valid, input) => {
			const message = checkField(form, input);

			setFieldError(input, message);
			return valid && !message;
		}, true);

	const finish = (form, result) => {
		const data = result?.data ?? {};
		const submit = form.querySelector('input[type="submit"]');

		if (result?.success) {
			setStatus(form, "success", data.message ?? "");
			if (data.reload) {
				window.location.reload();
				return;
			}
			form.reset();
			submit.disabled = false;
			return;
		}

		setStatus(form, "danger", data.message || text.failed);
		Object.entries(data.errors ?? {}).forEach(([name, message]) => {
			const input = form.elements[name];

			if (input) {
				setFieldError(input, message);
			}
		});
		submit.disabled = false;
	};

	const send = async (form) => {
		const data = new URLSearchParams({ action: ACTIONS[form.id], nonce: settings.nonce });

		fields(form).forEach((input) => data.set(input.name, input.value));
		form.querySelector('input[type="submit"]').disabled = true;
		setStatus(form, "info", text.sending);

		try {
			const response = await fetch(settings.ajaxUrl, { method: "POST", body: data, credentials: "same-origin" });

			finish(form, await response.json());
		} catch {
			finish(form, null);
		}
	};

	modal.addEventListener("modal:open", () => showForm("loginform"));

	modal.addEventListener("click", (event) => {
		const selector = Object.keys(SWITCHES).find((name) => event.target.closest(name));

		if (selector) {
			event.preventDefault();
			showForm(SWITCHES[selector]);
		}
	});

	modal.addEventListener("input", (event) => {
		const input = event.target;

		if (input.matches("input.text-danger")) {
			setFieldError(input, checkField(input.form, input));
		}
	});

	forms.forEach((form) => {
		if (!ACTIONS[form.id]) {
			return;
		}
		form.noValidate = true;
		form.addEventListener("submit", (event) => {
			event.preventDefault();
			if (checkForm(form)) {
				send(form);
			}
		});
	});
})();
