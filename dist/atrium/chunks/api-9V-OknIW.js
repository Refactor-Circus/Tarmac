import { AtriumIntegrationError as e } from "@refactor-circus/atrium";
// src/components/api.ts
var t = 2e3;
function n(e) {
	return e === "completed" || e === "failed";
}
function r(e) {
	switch (e) {
		case "completed": return "success";
		case "failed": return "error";
		case "running": return "info";
		default: return "neutral";
	}
}
function i(t) {
	if (!(t instanceof e) || t.status !== 422) return {};
	let n = t.body?.errors;
	return typeof n == "object" && n ? n : {};
}
function a(e) {
	return Object.values(i(e))[0]?.[0] ?? null;
}
async function o(e) {
	let t = new Uint8Array(await e.arrayBuffer()), n = "";
	for (let e = 0; e < t.length; e += 32768) n += String.fromCharCode(...t.subarray(e, e + 32768));
	return btoa(n);
}
function s(e) {
	return e == null ? "" : typeof e == "string" ? e : JSON.stringify(e);
}
function c(e) {
	let t = /* @__PURE__ */ new Map();
	for (let n of e) t.set(n.page, [...t.get(n.page) ?? [], n]);
	return [...t.entries()].sort(([e], [t]) => e - t).map(([e, t]) => ({
		page: e,
		blocks: t
	}));
}
export { s as a, n as i, c as n, r as o, a as r, o as s, t };
