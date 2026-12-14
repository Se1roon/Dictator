// Profile picture: say at once that a file is too large or not a picture, before uploading it.
// Only a convenience; the server checks the file itself (AvatarProcessor).

export function initAvatarCheck() {
    document.querySelectorAll('input[type="file"][data-max-bytes]').forEach((input) => {
        const allowed = input.accept.split(',').map((extension) => extension.trim().toLowerCase());

        input.addEventListener('change', () => {
            const file = input.files[0];
            let problem = '';

            if (file && !allowed.some((extension) => file.name.toLowerCase().endsWith(extension)))
                problem = input.dataset.labelType;
            else if (file && file.size > Number(input.dataset.maxBytes))
                problem = input.dataset.labelTooLarge;

            input.setCustomValidity(problem);
            if (problem)
                input.reportValidity();
        });
    });
}
