const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
class Image {
    constructor(src, alt, broken = true) {
        this.src = src; this.alt = alt; this.complete = true; this.naturalWidth = broken ? 0 : 64;
        this.dataset = {productImage: '/images/product-placeholder.svg'};
    }
    hasAttribute(name) { return name === 'data-product-image'; }
    getAttribute(name) { return name === 'src' ? this.src : null; }
}
const broken = new Image('http://localhost/products/1/image', 'Missing product');
const healthy = new Image('http://localhost/products/2/image', 'Healthy product', false);
const emptyPreview = new Image('', 'Selected preview');
const listeners = {};
vm.runInNewContext(fs.readFileSync('public/js/product-images.js', 'utf8'), {
    HTMLImageElement: Image, URL,
    document: {baseURI: 'http://localhost/products', addEventListener: (name, callback) => listeners[name] = callback,
        querySelectorAll: () => [broken, healthy, emptyPreview]},
});
assert.equal(broken.src, 'http://localhost/images/product-placeholder.svg');
assert.equal(broken.alt, 'Image unavailable: Missing product');
assert.equal(healthy.alt, 'Healthy product');
assert.equal(emptyPreview.src, '');
// A later catalog update is covered without binding new handlers to its image.
const dynamic = new Image('http://localhost/products/3/image', 'Later product');
listeners.error({target: dynamic});
assert.equal(dynamic.src, broken.src);
listeners.error({target: dynamic}); // Missing fallback itself must not loop.
assert.equal(dynamic.alt, 'Image unavailable: Later product');
dynamic.src = 'http://localhost/products/3/new-image';
listeners.load({target: dynamic});
assert.equal(dynamic.alt, 'Later product');
listeners.error({target: {}});
console.log('Passed: initial and dynamic fallbacks, healthy images, empty previews, loop protection and recovered previews.');
