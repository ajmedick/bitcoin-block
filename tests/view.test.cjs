const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const input = {valueAsNumber: 100000, addEventListener(name, callback) { this.update = callback; }};
const output = {};
const box = {dataset:{price:'100000',currency:'USD'},querySelector(tag){return tag==='input'?input:output;}};
vm.runInNewContext(fs.readFileSync('assets/view.js','utf8'),{document:{querySelectorAll(){return [box];}},Intl});
input.update();
assert.match(output.textContent, /100\.00/);
input.valueAsNumber = 0; input.update(); assert.match(output.textContent, /0\.00/);
for (const value of [-1, NaN, 1.5, 2100000000000001]) {input.valueAsNumber=value;input.update();assert.equal(output.textContent,'—');}
console.log('Converter tests passed');
