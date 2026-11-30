const fs = require('fs');
const path = require('path');
const vm = require('vm');

module.exports = function loadAmd(relativePath, globals, modules) {
    const filename = path.resolve(__dirname, '../../..', relativePath);
    let result;

    vm.runInNewContext(fs.readFileSync(filename, 'utf8'), {
        ...globals,
        define(dependencies, factory) {
            result = factory(...dependencies.map(name => modules[name]));
        }
    }, {filename});

    return result;
};
