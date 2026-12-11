import { o as e, r as t } from "./api-9V-OknIW.js";
import { AtriumIntegrationScreen as n, AtriumNoAccess as r, atriumStatus as i, integrationData as a, navigateTo as o, useAtriumIntegration as s, useHead as c } from "@refactor-circus/atrium";
import { UAlert as l, UBadge as ee, UButton as te, UCard as ne, UDashboardNavbar as re, UDashboardPanel as ie, UEmpty as u, UFormField as d, UInput as ae, USkeleton as f } from "@refactor-circus/atrium/ui";
import { Fragment as p, computed as m, createBlock as h, createCommentVNode as g, createElementBlock as _, createElementVNode as v, createTextVNode as y, createVNode as b, defineComponent as x, isRef as oe, openBlock as S, ref as C, renderList as se, shallowRef as w, toDisplayString as T, unref as E, watch as D, withCtx as O, withModifiers as k } from "vue";
import { useRoute as A } from "vue-router";
import { useI18n as j } from "vue-i18n";
// src/pages/documents/[document].vue?vue&type=script&setup=true&lang.ts
var M = {
	class: "space-y-4",
	"data-testid": "tarmac-document-page"
}, N = { class: "font-medium" }, P = {
	key: 2,
	class: "space-y-2",
	"data-testid": "tarmac-parses"
}, F = { class: "flex min-w-0 flex-wrap items-center justify-between gap-3" }, I = { class: "text-sm" }, L = {
	key: 0,
	class: "ms-2 text-muted tabular-nums"
}, R = { class: "ms-2 text-muted tabular-nums" }, z = /* @__PURE__ */ x({
	__name: "[document]",
	setup(x) {
		let z = A(), { t: B, locale: V } = j(), { client: H } = s("tarmac"), U = m(() => String(z.params.document)), W = w(null), G = w([]), K = w(null), q = C(!0), J = C(""), Y = C(!1), X = w(null), Z = C(!1), Q = m(() => i(K.value)), $ = m(() => W.value?.name ?? B("tarmac.document.title"));
		async function ce() {
			if (H) {
				q.value = !0, K.value = null;
				try {
					W.value = a(await H.GET("/documents/{document}", { params: { path: { document: U.value } } })).data, G.value = a(await H.GET("/documents/{document}/parses", { params: { path: { document: U.value } } })).data;
				} catch (e) {
					W.value = null, K.value = e;
				} finally {
					q.value = !1;
				}
			}
		}
		async function le() {
			if (H) {
				Y.value = !0, X.value = null;
				try {
					let e = J.value.trim() === "" ? {} : { parser: J.value.trim() }, t = a(await H.POST("/documents/{document}/parses", {
						params: { path: { document: U.value } },
						body: e
					})).data;
					await o(`/tarmac/parses/${t.id}`);
				} catch (e) {
					X.value = e;
				} finally {
					Y.value = !1;
				}
			}
		}
		async function ue() {
			if (H) {
				Z.value = !1;
				try {
					a(await H.DELETE("/documents/{document}", { params: { path: { document: U.value } } })), await o("/tarmac/documents");
				} catch {
					Z.value = !0;
				}
			}
		}
		let de = (e) => new Date(e).toLocaleString(V.value);
		return D(U, () => void ce(), { immediate: !0 }), c({ title: () => $.value }), (i, a) => {
			let o = te, s = re, c = r, m = u, x = l, C = f, w = ae, D = d, A = ne, j = ee, z = n, V = ie;
			return S(), h(V, null, {
				header: O(() => [b(s, { title: E($) }, {
					leading: O(() => [b(o, {
						to: "/tarmac/documents",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": E(B)("tarmac.back")
					}, null, 8, ["aria-label"])]),
					right: O(() => [E(W) ? (S(), h(o, {
						key: 0,
						color: "error",
						variant: "ghost",
						icon: "i-lucide-trash-2",
						"data-testid": "tarmac-document-delete",
						onClick: ue
					}, {
						default: O(() => [y(T(E(B)("tarmac.document.delete")), 1)]),
						_: 1
					})) : g("", !0)]),
					_: 1
				}, 8, ["title"])]),
				body: O(() => [b(z, {
					"screen-key": "tarmac.document",
					record: E(U)
				}, {
					default: O(() => [v("div", M, [E(Q) === 403 ? (S(), h(c, { key: 0 })) : E(Q) === 404 ? (S(), h(m, {
						key: 1,
						icon: "i-lucide-file-x",
						title: E(B)("tarmac.document.not_found"),
						description: E(B)("tarmac.document.not_found_description"),
						"data-testid": "tarmac-document-missing"
					}, null, 8, ["title", "description"])) : E(K) ? (S(), h(x, {
						key: 2,
						color: "error",
						title: E(B)("tarmac.document.load_failed"),
						"data-testid": "tarmac-document-failed"
					}, null, 8, ["title"])) : E(q) && !E(W) ? (S(), h(C, {
						key: 3,
						class: "h-24"
					})) : E(W) ? (S(), _(p, { key: 4 }, [
						E(Z) ? (S(), h(x, {
							key: 0,
							color: "error",
							title: E(B)("tarmac.document.delete_failed"),
							"data-testid": "tarmac-document-delete-failed"
						}, null, 8, ["title"])) : g("", !0),
						b(A, null, {
							default: O(() => [v("form", {
								class: "flex flex-wrap items-end gap-3",
								"data-testid": "tarmac-parse-form",
								onSubmit: k(le, ["prevent"])
							}, [b(D, {
								label: E(B)("tarmac.document.parser"),
								name: "parser"
							}, {
								default: O(() => [b(w, {
									modelValue: E(J),
									"onUpdate:modelValue": a[0] ||= (e) => oe(J) ? J.value = e : null,
									placeholder: E(B)("tarmac.document.parser_default"),
									class: "w-56",
									"data-testid": "tarmac-parse-parser"
								}, null, 8, ["modelValue", "placeholder"])]),
								_: 1
							}, 8, ["label"]), b(o, {
								type: "submit",
								icon: "i-lucide-scan-text",
								loading: E(Y),
								"data-testid": "tarmac-parse-submit"
							}, {
								default: O(() => [y(T(E(B)("tarmac.document.parse")), 1)]),
								_: 1
							}, 8, ["loading"])], 32), E(X) ? (S(), h(x, {
								key: 0,
								class: "mt-3",
								color: "error",
								title: E(t)(E(X)) ?? E(B)("tarmac.document.parse_failed"),
								"data-testid": "tarmac-parse-failed"
							}, null, 8, ["title"])) : g("", !0)]),
							_: 1
						}),
						v("h2", N, T(E(B)("tarmac.document.parses")), 1),
						E(G).length === 0 ? (S(), h(m, {
							key: 1,
							icon: "i-lucide-scan-text",
							title: E(B)("tarmac.document.no_parses"),
							description: E(B)("tarmac.document.no_parses_description"),
							"data-testid": "tarmac-parses-empty"
						}, null, 8, ["title", "description"])) : (S(), _("div", P, [(S(!0), _(p, null, se(E(G), (t) => (S(), h(A, {
							key: t.id,
							"data-testid": `tarmac-parse-${t.id}`
						}, {
							default: O(() => [v("div", F, [v("p", I, [
								b(j, {
									color: E(e)(t.status),
									variant: "subtle",
									size: "sm",
									label: E(B)(`tarmac.status.${t.status}`)
								}, null, 8, ["color", "label"]),
								b(j, {
									class: "ms-2",
									color: "neutral",
									variant: "outline",
									size: "sm",
									label: t.parser
								}, null, 8, ["label"]),
								t.page_count ? (S(), _("span", L, T(E(B)("tarmac.document.pages", { count: t.page_count })), 1)) : g("", !0),
								v("span", R, T(de(t.created_at)), 1)
							]), b(o, {
								to: `/tarmac/parses/${t.id}`,
								color: "neutral",
								variant: "subtle",
								"trailing-icon": "i-lucide-arrow-right",
								"data-testid": "tarmac-parse-open"
							}, {
								default: O(() => [y(T(E(B)("tarmac.open")), 1)]),
								_: 1
							}, 8, ["to"])])]),
							_: 2
						}, 1032, ["data-testid"]))), 128))]))
					], 64)) : g("", !0)])]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { z as default };
