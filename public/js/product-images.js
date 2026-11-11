(() => {
    const matches = image => image instanceof HTMLImageElement && image.hasAttribute('data-product-image');
    const fallbackUrl = image => new URL(image.dataset.productImage, document.baseURI).href;
    const unavailable = image => {
        if (!matches(image) || !image.getAttribute('src') || image.src === fallbackUrl(image)) return;
        image.dataset.originalAlt ??= image.alt;
        image.alt = `Image unavailable${image.dataset.originalAlt ? `: ${image.dataset.originalAlt}` : ''}`;
        image.src = fallbackUrl(image);
    };
    // Capture handles images inserted later by catalog and inventory refreshes too.
    document.addEventListener('error', event => unavailable(event.target), true);
    document.addEventListener('load', event => {
        const image = event.target;
        if (matches(image) && image.src !== fallbackUrl(image) && image.dataset.originalAlt !== undefined) {
            image.alt = image.dataset.originalAlt;
            delete image.dataset.originalAlt;
        }
    }, true);
    document.querySelectorAll('img[data-product-image]').forEach(image => {
        if (image.complete && image.naturalWidth === 0) unavailable(image);
    });
})();
