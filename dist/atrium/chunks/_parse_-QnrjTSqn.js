import { i as e, n as t, o as n, r, t as i } from "./api-9V-OknIW.js";
import { AtriumIntegrationScreen as a, AtriumNoAccess as ee, atriumStatus as o, integrationData as s, navigateTo as c, useAtriumIntegration as l, useHead as u } from "@refactor-circus/atrium";
import { UAlert as te, UBadge as ne, UButton as re, UCard as ie, UDashboardNavbar as ae, UDashboardPanel as oe, UEmpty as se, UFormField as ce, UInput as le, USkeleton as ue, UTextarea as de } from "@refactor-circus/atrium/ui";
import { Fragment as d, computed as f, createBlock as p, createCommentVNode as m, createElementBlock as h, createElementVNode as g, createTextVNode as _, createVNode as v, defineComponent as y, isRef as fe, normalizeClass as b, normalizeStyle as x, onBeforeUnmount as S, openBlock as C, reactive as w, ref as T, renderList as E, shallowRef as D, toDisplayString as O, unref as k, watch as pe, withCtx as A, withKeys as j, withModifiers as me } from "vue";
import { useRoute as he } from "vue-router";
import { useI18n as ge } from "vue-i18n";
// src/components/TarmacPageMap.vue?vue&type=script&setup=true&lang.ts
var M = {
	class: "relative w-full overflow-hidden rounded-md border border-default bg-elevated/40",
	style: { "aspect-ratio": "8.5 / 11" },
	"data-testid": "tarmac-page-map"
}, N = [
	"title",
	"data-testid",
	"data-chosen",
	"onClick",
	"onKeydown"
], P = { class: "px-0.5 text-dimmed" }, _e = /* @__PURE__ */ y({
	__name: "TarmacPageMap",
	props: {
		blocks: {},
		chosen: {}
	},
	emits: ["pick"],
	setup(e, { emit: t }) {
		let n = e, r = t, i = f(() => n.blocks.filter((e) => e.box !== null));
		function a(e) {
			let t = e.box;
			return {
				left: `${t.left * 100}%`,
				top: `${t.top * 100}%`,
				width: `${t.width * 100}%`,
				height: `${t.height * 100}%`
			};
		}
		return (t, n) => (C(), h("div", M, [(C(!0), h(d, null, E(k(i), (t) => (C(), h("div", {
			key: t.reference,
			class: b(["absolute cursor-pointer rounded-sm border text-[10px] leading-none", e.chosen?.includes(t.reference) ? "border-primary bg-primary/25 z-10" : t.grounding === "measured" ? "border-muted bg-default/60" : "border-dashed border-muted bg-default/40"]),
			style: x(a(t)),
			title: `${t.reference} · ${t.type}`,
			"data-testid": `tarmac-box-${t.reference}`,
			"data-chosen": e.chosen?.includes(t.reference) ? "true" : "false",
			role: "button",
			tabindex: "0",
			onClick: (e) => r("pick", t.reference),
			onKeydown: j((e) => r("pick", t.reference), ["enter"])
		}, [g("span", P, O(t.reference), 1)], 46, N))), 128))]));
	}
}), ve = {
	class: "space-y-4",
	"data-testid": "tarmac-parse-page"
}, ye = { class: "text-sm text-muted" }, be = ["data-testid"], xe = { class: "mb-2 font-medium" }, Se = { class: "space-y-2" }, Ce = { class: "mb-2 font-medium" }, we = { class: "flex flex-wrap items-center gap-2 text-sm" }, Te = { class: "text-muted" }, Ee = {
	key: 0,
	class: "text-muted tabular-nums"
}, De = { class: "mt-2 overflow-x-auto whitespace-pre-wrap text-sm" }, Oe = { class: "font-medium" }, ke = { class: "flex flex-wrap items-end gap-3" }, Ae = { class: "font-medium" }, je = {
	key: 0,
	class: "text-sm text-muted",
	"data-testid": "tarmac-extractions-empty"
}, Me = {
	key: 1,
	class: "space-y-2",
	"data-testid": "tarmac-extractions"
}, Ne = { class: "flex flex-wrap items-center justify-between gap-3" }, Pe = { class: "font-medium" }, F = { class: "flex flex-wrap items-end gap-3" }, Fe = {
	key: 2,
	class: "text-sm text-muted",
	"data-testid": "tarmac-analyses-empty"
}, Ie = {
	key: 3,
	class: "space-y-2",
	"data-testid": "tarmac-analyses"
}, Le = { class: "flex flex-wrap items-center justify-between gap-3" }, Re = { class: "font-medium" }, ze = {
	key: 0,
	class: "mt-2 text-sm text-error"
}, Be = {
	key: 1,
	class: "mt-2 max-h-80 overflow-auto text-sm"
}, I = /* @__PURE__ */ y({
	__name: "[parse]",
	setup(y) {
		let x = he(), { t: j } = ge(), { client: M } = l("tarmac"), N = f(() => String(x.params.parse)), P = D(null), I = D([]), L = D([]), R = D(null), z = T(!0), B = T([]), V = w({
			schema: "",
			instructions: "",
			firstPage: "",
			lastPage: ""
		}), H = T(null), U = T(!1), W = T(""), G = T(null), K = T(!1), q = null, J = f(() => o(R.value)), Ve = f(() => t(P.value?.blocks ?? [])), Y = f(() => ({ params: { path: { parse: N.value } } }));
		async function X() {
			if (M) {
				R.value = null;
				try {
					P.value = s(await M.GET("/parses/{parse}", Y.value)).data, e(P.value.status) ? await Z() : q = setTimeout(() => void X(), i);
				} catch (e) {
					P.value = null, R.value = e;
				} finally {
					z.value = !1;
				}
			}
		}
		async function Z() {
			M && (I.value = s(await M.GET("/parses/{parse}/extractions", Y.value)).data, L.value = s(await M.GET("/parses/{parse}/analyses", Y.value)).data, [...I.value, ...L.value].some((t) => !e(t.status)) && (q = setTimeout(() => void Z().catch(() => void 0), i)));
		}
		function Q(e) {
			B.value = B.value.includes(e) ? [] : [e];
		}
		async function He() {
			if (!M) return;
			H.value = null;
			let e;
			try {
				e = JSON.parse(V.schema);
			} catch {
				H.value = j("tarmac.extract.bad_json");
				return;
			}
			U.value = !0;
			try {
				let t = {
					schema: e,
					...V.instructions.trim() === "" ? {} : { instructions: V.instructions.trim() },
					...V.firstPage === "" ? {} : { first_page: Number(V.firstPage) },
					...V.lastPage === "" ? {} : { last_page: Number(V.lastPage) }
				}, n = s(await M.POST("/parses/{parse}/extractions", {
					...Y.value,
					body: t
				})).data;
				await c(`/tarmac/extractions/${n.id}`);
			} catch (e) {
				H.value = r(e) ?? j("tarmac.extract.failed");
			} finally {
				U.value = !1;
			}
		}
		async function $(e) {
			if (M) {
				K.value = !0, G.value = null;
				try {
					if (e === "outline") s(await M.POST("/parses/{parse}/outlines", Y.value));
					else if (e === "schema") s(await M.POST("/parses/{parse}/schemas", {
						...Y.value,
						body: {}
					}));
					else {
						let e = W.value.split(",").map((e) => e.trim()).filter((e) => e !== "").map((e) => ({ name: e }));
						s(await M.POST("/parses/{parse}/splits", {
							...Y.value,
							body: { types: e }
						}));
					}
					await Z();
				} catch (e) {
					G.value = r(e) ?? j("tarmac.analyses.failed");
				} finally {
					K.value = !1;
				}
			}
		}
		function Ue(e) {
			V.schema = JSON.stringify(e.result?.schema ?? {}, null, 2);
		}
		return pe(N, () => void X(), { immediate: !0 }), S(() => {
			q !== null && clearTimeout(q);
		}), u({ title: () => j("tarmac.parse.title") }), (t, r) => {
			let i = re, o = ae, s = ee, c = se, l = te, u = ue, f = ne, y = ie, x = de, S = ce, w = le, T = a, D = oe;
			return C(), p(D, null, {
				header: A(() => [v(o, { title: k(j)("tarmac.parse.title") }, {
					leading: A(() => [v(i, {
						to: k(P) ? `/tarmac/documents/${k(P).document}` : "/tarmac/documents",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": k(j)("tarmac.back")
					}, null, 8, ["to", "aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: A(() => [v(T, {
					"screen-key": "tarmac.parse",
					record: k(N)
				}, {
					default: A(() => [g("div", ve, [k(J) === 403 ? (C(), p(s, { key: 0 })) : k(J) === 404 ? (C(), p(c, {
						key: 1,
						icon: "i-lucide-file-x",
						title: k(j)("tarmac.parse.not_found"),
						description: k(j)("tarmac.parse.not_found_description"),
						"data-testid": "tarmac-parse-missing"
					}, null, 8, ["title", "description"])) : k(R) ? (C(), p(l, {
						key: 2,
						color: "error",
						title: k(j)("tarmac.parse.load_failed"),
						"data-testid": "tarmac-parse-load-failed"
					}, null, 8, ["title"])) : k(z) && !k(P) ? (C(), p(u, {
						key: 3,
						class: "h-24"
					})) : k(P) ? (C(), h(d, { key: 4 }, [g("p", null, [v(f, {
						color: k(n)(k(P).status),
						variant: "subtle",
						label: k(j)(`tarmac.status.${k(P).status}`),
						"data-testid": "tarmac-parse-status"
					}, null, 8, ["color", "label"]), v(f, {
						class: "ms-2",
						color: "neutral",
						variant: "outline",
						label: k(P).parser
					}, null, 8, ["label"])]), k(P).status === "failed" ? (C(), p(l, {
						key: 0,
						color: "error",
						title: k(j)("tarmac.parse.failed"),
						description: k(P).failure ?? void 0,
						"data-testid": "tarmac-parse-failure"
					}, null, 8, ["title", "description"])) : k(e)(k(P).status) ? (C(), h(d, { key: 2 }, [
						g("p", ye, O(k(j)("tarmac.parse.map_note")), 1),
						(C(!0), h(d, null, E(k(Ve), (e) => (C(), h("div", {
							key: e.page,
							class: "grid gap-4 lg:grid-cols-2",
							"data-testid": `tarmac-page-${e.page}`
						}, [g("div", null, [g("h2", xe, O(k(j)("tarmac.page", { page: e.page })), 1), v(_e, {
							blocks: e.blocks,
							chosen: k(B),
							onPick: Q
						}, null, 8, ["blocks", "chosen"])]), g("div", Se, [g("h2", Ce, O(k(j)("tarmac.parse.blocks")), 1), (C(!0), h(d, null, E(e.blocks, (e) => (C(), p(y, {
							key: e.reference,
							class: b(k(B).includes(e.reference) ? "ring-2 ring-primary" : ""),
							"data-testid": `tarmac-block-${e.reference}`
						}, {
							default: A(() => [g("div", we, [
								v(i, {
									color: "neutral",
									variant: "subtle",
									size: "xs",
									label: e.reference,
									"data-testid": "tarmac-block-pick",
									onClick: (t) => Q(e.reference)
								}, null, 8, ["label", "onClick"]),
								v(f, {
									color: "neutral",
									variant: "outline",
									size: "sm",
									label: e.type
								}, null, 8, ["label"]),
								g("span", Te, O(e.grounding === "measured" ? k(j)("tarmac.parse.measured") : k(j)("tarmac.parse.estimated")), 1),
								e.confidence === null ? m("", !0) : (C(), h("span", Ee, O(k(j)("tarmac.parse.confidence", { percent: Math.round(e.confidence * 100) })), 1))
							]), g("pre", De, O(e.text), 1)]),
							_: 2
						}, 1032, ["class", "data-testid"]))), 128))])], 8, be))), 128)),
						g("h2", Oe, O(k(j)("tarmac.extract.title")), 1),
						v(y, null, {
							default: A(() => [g("form", {
								class: "space-y-3",
								"data-testid": "tarmac-extract-form",
								onSubmit: me(He, ["prevent"])
							}, [
								v(S, {
									label: k(j)("tarmac.extract.schema"),
									name: "schema"
								}, {
									default: A(() => [v(x, {
										modelValue: k(V).schema,
										"onUpdate:modelValue": r[0] ||= (e) => k(V).schema = e,
										rows: 8,
										class: "w-full font-mono",
										"data-testid": "tarmac-extract-schema"
									}, null, 8, ["modelValue"])]),
									_: 1
								}, 8, ["label"]),
								v(S, {
									label: k(j)("tarmac.extract.instructions"),
									name: "instructions"
								}, {
									default: A(() => [v(w, {
										modelValue: k(V).instructions,
										"onUpdate:modelValue": r[1] ||= (e) => k(V).instructions = e,
										class: "w-full",
										"data-testid": "tarmac-extract-instructions"
									}, null, 8, ["modelValue"])]),
									_: 1
								}, 8, ["label"]),
								g("div", ke, [
									v(S, {
										label: k(j)("tarmac.extract.first_page"),
										name: "first_page"
									}, {
										default: A(() => [v(w, {
											modelValue: k(V).firstPage,
											"onUpdate:modelValue": r[2] ||= (e) => k(V).firstPage = e,
											type: "number",
											min: "1",
											class: "w-28",
											"data-testid": "tarmac-extract-first"
										}, null, 8, ["modelValue"])]),
										_: 1
									}, 8, ["label"]),
									v(S, {
										label: k(j)("tarmac.extract.last_page"),
										name: "last_page"
									}, {
										default: A(() => [v(w, {
											modelValue: k(V).lastPage,
											"onUpdate:modelValue": r[3] ||= (e) => k(V).lastPage = e,
											type: "number",
											min: "1",
											class: "w-28",
											"data-testid": "tarmac-extract-last"
										}, null, 8, ["modelValue"])]),
										_: 1
									}, 8, ["label"]),
									v(i, {
										type: "submit",
										icon: "i-lucide-list-checks",
										loading: k(U),
										"data-testid": "tarmac-extract-submit"
									}, {
										default: A(() => [_(O(k(j)("tarmac.extract.submit")), 1)]),
										_: 1
									}, 8, ["loading"]),
									v(i, {
										color: "neutral",
										variant: "subtle",
										icon: "i-lucide-wand-sparkles",
										loading: k(K),
										"data-testid": "tarmac-suggest-schema",
										onClick: r[4] ||= (e) => $("schema")
									}, {
										default: A(() => [_(O(k(j)("tarmac.extract.suggest")), 1)]),
										_: 1
									}, 8, ["loading"])
								])
							], 32), k(H) ? (C(), p(l, {
								key: 0,
								class: "mt-3",
								color: "error",
								title: k(H),
								"data-testid": "tarmac-extract-failed"
							}, null, 8, ["title"])) : m("", !0)]),
							_: 1
						}),
						g("h2", Ae, O(k(j)("tarmac.extract.extractions")), 1),
						k(I).length === 0 ? (C(), h("p", je, O(k(j)("tarmac.extract.none")), 1)) : (C(), h("div", Me, [(C(!0), h(d, null, E(k(I), (e) => (C(), p(y, {
							key: e.id,
							"data-testid": `tarmac-extraction-${e.id}`
						}, {
							default: A(() => [g("div", Ne, [g("p", null, [v(f, {
								color: k(n)(e.status),
								variant: "subtle",
								size: "sm",
								label: k(j)(`tarmac.status.${e.status}`)
							}, null, 8, ["color", "label"]), e.needs_review ? (C(), p(f, {
								key: 0,
								class: "ms-2",
								color: "warning",
								variant: "subtle",
								size: "sm",
								label: k(j)("tarmac.extract.needs_review")
							}, null, 8, ["label"])) : m("", !0)]), v(i, {
								to: `/tarmac/extractions/${e.id}`,
								color: "neutral",
								variant: "subtle",
								"trailing-icon": "i-lucide-arrow-right",
								"data-testid": "tarmac-extraction-open"
							}, {
								default: A(() => [_(O(k(j)("tarmac.open")), 1)]),
								_: 1
							}, 8, ["to"])])]),
							_: 2
						}, 1032, ["data-testid"]))), 128))])),
						g("h2", Pe, O(k(j)("tarmac.analyses.title")), 1),
						v(y, null, {
							default: A(() => [g("div", F, [
								v(i, {
									color: "neutral",
									variant: "subtle",
									icon: "i-lucide-list-tree",
									loading: k(K),
									"data-testid": "tarmac-outline",
									onClick: r[5] ||= (e) => $("outline")
								}, {
									default: A(() => [_(O(k(j)("tarmac.analyses.outline")), 1)]),
									_: 1
								}, 8, ["loading"]),
								v(S, {
									label: k(j)("tarmac.analyses.split_types"),
									name: "types"
								}, {
									default: A(() => [v(w, {
										modelValue: k(W),
										"onUpdate:modelValue": r[6] ||= (e) => fe(W) ? W.value = e : null,
										placeholder: "invoice, packing_slip",
										class: "w-72",
										"data-testid": "tarmac-split-types"
									}, null, 8, ["modelValue"])]),
									_: 1
								}, 8, ["label"]),
								v(i, {
									color: "neutral",
									variant: "subtle",
									icon: "i-lucide-split",
									loading: k(K),
									"data-testid": "tarmac-split",
									onClick: r[7] ||= (e) => $("split")
								}, {
									default: A(() => [_(O(k(j)("tarmac.analyses.split")), 1)]),
									_: 1
								}, 8, ["loading"])
							]), k(G) ? (C(), p(l, {
								key: 0,
								class: "mt-3",
								color: "error",
								title: k(G),
								"data-testid": "tarmac-analysis-failed"
							}, null, 8, ["title"])) : m("", !0)]),
							_: 1
						}),
						k(L).length === 0 ? (C(), h("p", Fe, O(k(j)("tarmac.analyses.none")), 1)) : (C(), h("div", Ie, [(C(!0), h(d, null, E(k(L), (e) => (C(), p(y, {
							key: e.id,
							"data-testid": `tarmac-analysis-${e.id}`
						}, {
							default: A(() => [g("div", Le, [g("p", null, [
								g("span", Re, O(k(j)(`tarmac.analyses.kind.${e.kind}`)), 1),
								v(f, {
									class: "ms-2",
									color: k(n)(e.status),
									variant: "subtle",
									size: "sm",
									label: k(j)(`tarmac.status.${e.status}`)
								}, null, 8, ["color", "label"]),
								e.needs_review ? (C(), p(f, {
									key: 0,
									class: "ms-2",
									color: "warning",
									variant: "subtle",
									size: "sm",
									label: k(j)("tarmac.extract.needs_review")
								}, null, 8, ["label"])) : m("", !0)
							]), e.kind === "schema" && e.status === "completed" ? (C(), p(i, {
								key: 0,
								color: "neutral",
								variant: "subtle",
								size: "sm",
								"data-testid": "tarmac-use-schema",
								onClick: (t) => Ue(e)
							}, {
								default: A(() => [_(O(k(j)("tarmac.extract.use")), 1)]),
								_: 1
							}, 8, ["onClick"])) : m("", !0)]), e.failure ? (C(), h("p", ze, O(e.failure), 1)) : e.result ? (C(), h("pre", Be, O(JSON.stringify(e.result, null, 2)), 1)) : m("", !0)]),
							_: 2
						}, 1032, ["data-testid"]))), 128))]))
					], 64)) : (C(), p(l, {
						key: 1,
						color: "info",
						icon: "i-lucide-loader",
						title: k(j)("tarmac.parse.working"),
						"data-testid": "tarmac-parse-working"
					}, null, 8, ["title"]))], 64)) : m("", !0)])]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { I as default };
