import { a as e, i as t, o as ee, t as te } from "./api-9V-OknIW.js";
import { AtriumIntegrationScreen as ne, AtriumNoAccess as re, atriumStatus as ie, integrationData as n, useAtriumIntegration as r, useHead as i } from "@refactor-circus/atrium";
import { UAlert as ae, UBadge as oe, UButton as a, UCard as o, UDashboardNavbar as s, UDashboardPanel as c, UEmpty as l, USkeleton as u } from "@refactor-circus/atrium/ui";
import { Fragment as d, computed as f, createBlock as p, createCommentVNode as m, createElementBlock as h, createElementVNode as g, createVNode as _, defineComponent as v, onBeforeUnmount as y, openBlock as b, ref as x, renderList as S, shallowRef as C, toDisplayString as w, unref as T, watch as E, withCtx as D } from "vue";
import { useRoute as O } from "vue-router";
import { useI18n as k } from "vue-i18n";
// src/pages/extractions/[extraction].vue?vue&type=script&setup=true&lang.ts
var A = {
	class: "space-y-4",
	"data-testid": "tarmac-extraction-page"
}, j = { class: "font-medium" }, M = {
	key: 1,
	class: "space-y-2",
	"data-testid": "tarmac-fields"
}, N = { class: "flex min-w-0 flex-wrap items-start justify-between gap-3" }, P = { class: "min-w-0" }, F = { class: "font-mono text-sm text-muted" }, I = {
	class: "break-words font-medium",
	"data-testid": "tarmac-field-value"
}, L = { class: "mt-1 text-sm text-muted" }, R = { key: 0 }, z = {
	key: 1,
	class: "ms-1 tabular-nums"
}, B = { class: "flex flex-wrap gap-1" }, V = { class: "font-medium" }, H = {
	class: "overflow-x-auto text-sm",
	"data-testid": "tarmac-extraction-result"
}, U = /* @__PURE__ */ v({
	__name: "[extraction]",
	setup(v) {
		let U = O(), { t: W } = k(), { client: G } = r("tarmac"), K = f(() => String(U.params.extraction)), q = C(null), J = C(null), Y = x(!0), X = null, Z = f(() => ie(J.value)), Q = f(() => q.value?.fields ?? []);
		async function $() {
			if (G) {
				J.value = null;
				try {
					q.value = n(await G.GET("/extractions/{extraction}", { params: { path: { extraction: K.value } } })).data, t(q.value.status) || (X = setTimeout(() => void $(), te));
				} catch (e) {
					q.value = null, J.value = e;
				} finally {
					Y.value = !1;
				}
			}
		}
		return E(K, () => void $(), { immediate: !0 }), y(() => {
			X !== null && clearTimeout(X);
		}), i({ title: () => W("tarmac.extraction.title") }), (te, ie) => {
			let n = a, r = s, i = re, f = l, v = ae, y = u, x = oe, C = o, E = ne, O = c;
			return b(), p(O, null, {
				header: D(() => [_(r, { title: T(W)("tarmac.extraction.title") }, {
					leading: D(() => [_(n, {
						to: T(q) ? `/tarmac/parses/${T(q).parse}` : "/tarmac/documents",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": T(W)("tarmac.back")
					}, null, 8, ["to", "aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: D(() => [_(E, {
					"screen-key": "tarmac.extraction",
					record: T(K)
				}, {
					default: D(() => [g("div", A, [T(Z) === 403 ? (b(), p(i, { key: 0 })) : T(Z) === 404 ? (b(), p(f, {
						key: 1,
						icon: "i-lucide-file-x",
						title: T(W)("tarmac.extraction.not_found"),
						description: T(W)("tarmac.extraction.not_found_description"),
						"data-testid": "tarmac-extraction-missing"
					}, null, 8, ["title", "description"])) : T(J) ? (b(), p(v, {
						key: 2,
						color: "error",
						title: T(W)("tarmac.extraction.load_failed"),
						"data-testid": "tarmac-extraction-failed"
					}, null, 8, ["title"])) : T(Y) && !T(q) ? (b(), p(y, {
						key: 3,
						class: "h-24"
					})) : T(q) ? (b(), h(d, { key: 4 }, [g("p", null, [_(x, {
						color: T(ee)(T(q).status),
						variant: "subtle",
						label: T(W)(`tarmac.status.${T(q).status}`),
						"data-testid": "tarmac-extraction-status"
					}, null, 8, ["color", "label"]), T(q).needs_review ? (b(), p(x, {
						key: 0,
						class: "ms-2",
						color: "warning",
						variant: "subtle",
						icon: "i-lucide-triangle-alert",
						label: T(W)("tarmac.extract.needs_review"),
						"data-testid": "tarmac-extraction-review"
					}, null, 8, ["label"])) : m("", !0)]), T(q).status === "failed" ? (b(), p(v, {
						key: 0,
						color: "error",
						title: T(W)("tarmac.extraction.failed"),
						description: T(q).failure ?? void 0,
						"data-testid": "tarmac-extraction-failure"
					}, null, 8, ["title", "description"])) : T(t)(T(q).status) ? (b(), h(d, { key: 2 }, [
						g("h2", j, w(T(W)("tarmac.extraction.fields")), 1),
						T(Q).length === 0 ? (b(), p(f, {
							key: 0,
							icon: "i-lucide-list-x",
							title: T(W)("tarmac.extraction.no_fields"),
							"data-testid": "tarmac-fields-empty"
						}, null, 8, ["title"])) : (b(), h("div", M, [(b(!0), h(d, null, S(T(Q), (t) => (b(), p(C, {
							key: t.path,
							"data-testid": `tarmac-field-${t.path}`
						}, {
							default: D(() => [g("div", N, [g("div", P, [
								g("p", F, w(t.path), 1),
								g("p", I, w(t.value === null ? T(W)("tarmac.extraction.no_value") : T(e)(t.value)), 1),
								g("p", L, [
									t.blocks.length === 0 ? (b(), h("span", R, w(T(W)("tarmac.extraction.nothing_cited")), 1)) : m("", !0),
									(b(!0), h(d, null, S(t.blocks, (e) => (b(), p(x, {
										key: e.reference,
										class: "me-1",
										color: "neutral",
										variant: "outline",
										size: "sm",
										label: `${e.reference} · ${T(W)("tarmac.extraction.cited", { page: e.page })}`
									}, null, 8, ["label"]))), 128)),
									t.confidence === null ? m("", !0) : (b(), h("span", z, w(T(W)("tarmac.parse.confidence", { percent: Math.round(t.confidence * 100) })), 1))
								])
							]), g("div", B, [(b(!0), h(d, null, S(t.reasons, (e) => (b(), p(x, {
								key: e,
								color: "warning",
								variant: "subtle",
								size: "sm",
								label: T(W)(`tarmac.extraction.reasons.${e}`),
								"data-testid": `tarmac-reason-${e}`
							}, null, 8, ["label", "data-testid"]))), 128)), t.needs_review ? m("", !0) : (b(), p(x, {
								key: 0,
								color: "success",
								variant: "subtle",
								size: "sm",
								icon: "i-lucide-check",
								label: T(W)("tarmac.status.completed")
							}, null, 8, ["label"]))])])]),
							_: 2
						}, 1032, ["data-testid"]))), 128))])),
						g("h2", V, w(T(W)("tarmac.extraction.result")), 1),
						_(C, null, {
							default: D(() => [g("pre", H, w(JSON.stringify(T(q).result, null, 2)), 1)]),
							_: 1
						})
					], 64)) : (b(), p(v, {
						key: 1,
						color: "info",
						icon: "i-lucide-loader",
						title: T(W)("tarmac.extraction.working"),
						"data-testid": "tarmac-extraction-working"
					}, null, 8, ["title"]))], 64)) : m("", !0)])]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { U as default };
