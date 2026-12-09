// Run: node tests/webmcp.test.js
const fs = require('fs');
const assert = require('assert');
const src = fs.readFileSync(__dirname + '/../assets/webmcp.js', 'utf8');
const registered = [];
const posts = [];
Object.defineProperty(globalThis, 'navigator', { value: { modelContext: { registerTool: (t) => registered.push(t) } }, configurable: true });
global.document = { addEventListener() {} };
global.window = {
  EAR_WEBMCP: { endpoint: 'https://erectin.info/wp-json/erectin/v1/mcp', tools: [
    { name: 'search_products', description: 'd', inputSchema: { type: 'object', properties: {} } },
    { name: 'get_store_info', description: 'd', inputSchema: { type: 'object', properties: {} } } ] },
  addEventListener() {},
};
global.fetch = async (url, opts) => { posts.push([url, JSON.parse(opts.body)]);
  return { json: async () => ({ jsonrpc: '2.0', id: 1, result: { content: [{ type: 'text', text: '{"products":[]}' }], isError: false } }) }; };
eval(src);
(async () => {
  assert.deepStrictEqual(registered.map(t => t.name), ['search_products', 'get_store_info']);
  for (const t of registered) { assert.ok(t.description && t.inputSchema && typeof t.execute === 'function'); }
  const r = await registered[0].execute({ query: 'erectin' });
  assert.strictEqual(r.isError, false);
  assert.strictEqual(posts[0][0], 'https://erectin.info/wp-json/erectin/v1/mcp');
  assert.deepStrictEqual(posts[0][1].params, { name: 'search_products', arguments: { query: 'erectin' } });
  console.log('webmcp: all passed');
})().catch(e => { console.error(e); process.exit(1); });
