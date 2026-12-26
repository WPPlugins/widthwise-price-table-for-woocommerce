/* Widthwise: shows the price of the size that is entered. */
(() => {
	'use strict';

	const nextIndex = (sizes, size) => sizes.findIndex((candidate) => candidate >= size - 0.00001);
	const fitsStep = (size, step) => !step || Math.abs(size / step - Math.round(size / step)) < 0.0001;

	document.querySelectorAll('[data-widthwise]').forEach((root) => {
		const config = JSON.parse(root.dataset.widthwise);
		const inputs = [...root.querySelectorAll('input')];
		const result = root.querySelector('.widthwise-result');

		const show = (text, price) => {
			result.textContent = text;
			result.classList.toggle('widthwise-result--price', price);
		};

		const update = () => {
			inputs.forEach((input) => {
				const filled = input.value !== '' || input.validity.badInput;

				// Clear the own message first: while it is set, the field counts as invalid.
				input.setCustomValidity('');

				if (filled && input.validity.valid && !fitsStep(input.valueAsNumber, config.step)) {
					input.setCustomValidity(config.text.invalid);
				}

				input.setAttribute('aria-invalid', String(filled && !input.validity.valid));
			});

			if (inputs.some((input) => input.getAttribute('aria-invalid') === 'true')) {
				show(config.text.invalid, false);
				return;
			}

			if (inputs.some((input) => !(input.valueAsNumber > 0))) {
				show(config.text.enter, false);
				return;
			}

			const column = nextIndex(config.widths, inputs[0].valueAsNumber);
			const price = config.prices[nextIndex(config.heights, inputs[1].valueAsNumber)]?.[column] ?? null;

			show(price ?? config.text.none, price !== null);
		};

		root.addEventListener('input', update);
		update();
	});
})();
