const preview = document.querySelector('[data-slideshow-preview-content]');

if (preview) {
    const reportSize = () => {
        window.parent.postMessage({
            type: 'jobic:slideshow-preview:size',
            device: preview.dataset.slideshowPreviewContent,
            height: Math.ceil(Math.max(preview.getBoundingClientRect().height, preview.scrollHeight)),
        }, '*');
    };

    new ResizeObserver(reportSize).observe(preview);
    window.addEventListener('load', reportSize);
    preview.addEventListener('click', event => {
        if (event.target.closest('a[href]')) event.preventDefault();
    });
    reportSize();
}
