import { r as e, s as t } from "./api-9V-OknIW.js";
import { AtriumIntegrationScreen as n, AtriumNoAccess as r, atriumStatus as i, integrationData as a, navigateTo as o, useAtriumIntegration as s, useHead as c } from "@refactor-circus/atrium";
import { UAlert as l, UBadge as u, UButton as d, UCard as f, UDashboardNavbar as p, UDashboardPanel as ee, UEmpty as m, UFormField as h, UInput as g, USkeleton as _ } from "@refactor-circus/atrium/ui";
import { Fragment as te, computed as v, createBlock as y, createCommentVNode as b, createElementBlock as x, createElementVNode as S, createTextVNode as C, createVNode as w, defineComponent as T, onMounted as E, openBlock as D, ref as O, renderList as k, shallowRef as A, toDisplayString as j, unref as M, withCtx as N } from "vue";
import { useI18n as P } from "vue-i18n";
// src/pages/documents/index.vue?vue&type=script&setup=true&lang.ts
var ne = {
	class: "space-y-4",
	"data-testid": "tarmac-documents-page"
}, re = {
	key: 4,
	class: "space-y-2",
	"data-testid": "tarmac-documents"
}, F = { class: "flex min-w-0 flex-wrap items-center justify-between gap-3" }, I = { class: "min-w-0" }, L = { class: "truncate font-medium" }, R = { class: "text-sm text-muted" }, z = { class: "ms-2 tabular-nums" }, B = { class: "ms-2 tabular-nums" }, V = /* @__PURE__ */ T({
	__name: "index",
	setup(T, { expose: V }) {
		let { t: H, locale: U } = P(), { client: W } = s("tarmac"), G = A([]), K = A(null), q = A(null), J = O(!0), Y = O(!1), X = A(null);
		c({ title: () => H("tarmac.title") });
		let Z = v(() => X.value === null ? null : i(X.value) === 403 ? H("tarmac.documents.forbidden") : e(X.value) ?? H("tarmac.documents.upload_failed"));
		async function Q(e = null) {
			if (W) {
				J.value = !0, q.value = null;
				try {
					let t = a(await W.GET("/documents", { params: { query: e === null ? {} : { cursor: e } } }));
					G.value = e === null ? t.data : [...G.value, ...t.data], K.value = t.meta?.next_cursor ?? null;
				} catch (e) {
					q.value = e;
				} finally {
					J.value = !1;
				}
			}
		}
		async function $(e) {
			if (W && e) {
				Y.value = !0, X.value = null;
				try {
					let n = a(await W.POST("/documents", { body: {
						name: e.name,
						content: await t(e)
					} })).data;
					await o(`/tarmac/documents/${n.id}`);
				} catch (e) {
					X.value = e;
				} finally {
					Y.value = !1;
				}
			}
		}
		function ie(e) {
			$(e.target?.files?.[0]);
		}
		let ae = (e) => new Date(e).toLocaleString(U.value);
		return V({ upload: $ }), E(() => void Q()), (e, t) => {
			let a = p, o = g, s = h, c = l, v = f, T = r, E = _, O = m, A = u, P = d, V = n, W = ee;
			return D(), y(W, null, {
				header: N(() => [w(a, { title: M(H)("tarmac.title") }, null, 8, ["title"])]),
				body: N(() => [w(V, { "screen-key": "tarmac.documents" }, {
					default: N(() => [S("div", ne, [w(v, null, {
						default: N(() => [w(s, {
							label: M(H)("tarmac.documents.upload"),
							description: M(H)("tarmac.documents.file"),
							name: "file"
						}, {
							default: N(() => [w(o, {
								type: "file",
								accept: "application/pdf,image/png,image/jpeg,image/webp",
								disabled: M(Y),
								class: "w-full",
								"data-testid": "tarmac-upload-file",
								onChange: ie
							}, null, 8, ["disabled"])]),
							_: 1
						}, 8, ["label", "description"]), M(Z) ? (D(), y(c, {
							key: 0,
							class: "mt-3",
							color: "error",
							title: M(Z),
							"data-testid": "tarmac-upload-failed"
						}, null, 8, ["title"])) : b("", !0)]),
						_: 1
					}), ("atriumStatus" in e ? e.atriumStatus : M(i))(M(q)) === 403 ? (D(), y(T, { key: 0 })) : M(q) ? (D(), y(c, {
						key: 1,
						color: "error",
						title: M(H)("tarmac.documents.load_failed"),
						"data-testid": "tarmac-documents-failed"
					}, null, 8, ["title"])) : M(J) && M(G).length === 0 ? (D(), y(E, {
						key: 2,
						class: "h-24"
					})) : M(G).length === 0 ? (D(), y(O, {
						key: 3,
						icon: "i-lucide-file-scan",
						title: M(H)("tarmac.documents.empty"),
						description: M(H)("tarmac.documents.empty_description"),
						"data-testid": "tarmac-documents-empty"
					}, null, 8, ["title", "description"])) : (D(), x("div", re, [(D(!0), x(te, null, k(M(G), (e) => (D(), y(v, {
						key: e.id,
						"data-testid": `tarmac-document-${e.id}`
					}, {
						default: N(() => [S("div", F, [S("div", I, [S("p", L, j(e.name), 1), S("p", R, [
							w(A, {
								color: "neutral",
								variant: "subtle",
								size: "sm",
								label: e.mime_type
							}, null, 8, ["label"]),
							S("span", z, j(M(H)("tarmac.documents.bytes", { bytes: e.bytes.toLocaleString(M(U)) })), 1),
							S("span", B, j(ae(e.created_at)), 1)
						])]), w(P, {
							to: `/tarmac/documents/${e.id}`,
							color: "neutral",
							variant: "subtle",
							"trailing-icon": "i-lucide-arrow-right",
							"data-testid": "tarmac-document-open"
						}, {
							default: N(() => [C(j(M(H)("tarmac.open")), 1)]),
							_: 1
						}, 8, ["to"])])]),
						_: 2
					}, 1032, ["data-testid"]))), 128)), M(K) ? (D(), y(P, {
						key: 0,
						color: "neutral",
						variant: "ghost",
						loading: M(J),
						"data-testid": "tarmac-documents-more",
						onClick: t[0] ||= (e) => Q(M(K))
					}, {
						default: N(() => [C(j(M(H)("tarmac.more")), 1)]),
						_: 1
					}, 8, ["loading"])) : b("", !0)]))])]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { V as default };
