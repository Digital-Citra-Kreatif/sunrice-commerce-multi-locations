function m() {
  const r = globalThis.Sunrice;
  if (!r)
    throw new Error("[sunrice] This script runs outside the Sunrice admin panel (window.Sunrice is missing).");
  return r;
}
function v(r) {
  const t = m();
  if (t.version !== 3)
    throw new Error(`[sunrice] This plugin was built for admin runtime 3, but the panel runs ${t.version}. Rebuild it with a matching @imajiner/admin-sdk.`);
  for (const [n, c] of Object.entries(r.pages ?? {}))
    t.registerPage(n, c);
  for (const [n, c] of Object.entries(r.lazyPages ?? {}))
    t.registerPageLoader(n, c);
}
function s(r, t = {}) {
  return m().t(r, t);
}
function E(r = "") {
  return m().adminUrl(r);
}
const w = globalThis.Sunrice;
if (!w) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const e = w.modules["react/jsx-runtime"], C = globalThis.Sunrice;
if (!C) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const b = C.modules["@inertiajs/react"], T = globalThis.Sunrice;
if (!T) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const y = T.modules.react, k = globalThis.Sunrice;
if (!k) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const a = k.modules["@imajiner/admin-sdk/ui"], S = (r) => r.props.flash?.error ?? "", p = (r) => Object.fromEntries(Object.entries(r).map(([t, n]) => [t, s(n)]));
function O({ stock: r, movements: t, canUpdate: n, modes: c, reasons: i, destinations: o }) {
  const l = E("locations/stock"), d = `${l}/${r.id}/actions`;
  a.useBreadcrumbs([{ label: s("Stock at locations"), href: l }, { label: r.title }]);
  const [x, u] = y.useState(null), h = () => u(null);
  return /* @__PURE__ */ e.jsxs("div", { className: "locations-page", children: [
    /* @__PURE__ */ e.jsx(b.Head, { title: r.title }),
    /* @__PURE__ */ e.jsx(
      a.PageHeader,
      {
        title: r.title,
        back: { href: l, label: s("Back to :resource", { resource: s("Stock at locations").toLowerCase() }) },
        actions: n && o.length > 0 && /* @__PURE__ */ e.jsx(a.Button, { variant: "outline", onClick: () => u("transfer"), children: s("Transfer stock") }),
        primary: n && /* @__PURE__ */ e.jsx(a.Button, { onClick: () => u("adjust"), children: s("Adjust stock") })
      }
    ),
    /* @__PURE__ */ e.jsx(a.Card, { children: /* @__PURE__ */ e.jsx(a.CardContent, { children: /* @__PURE__ */ e.jsxs("dl", { className: "locations-facts", children: [
      /* @__PURE__ */ e.jsx(j, { label: s("Product"), children: r.product }),
      /* @__PURE__ */ e.jsx(j, { label: s("Variant"), children: r.variant }),
      /* @__PURE__ */ e.jsx(j, { label: s("SKU"), children: r.sku }),
      /* @__PURE__ */ e.jsx(j, { label: s("Location"), children: r.location }),
      /* @__PURE__ */ e.jsx(j, { label: s("Stock"), children: String(r.quantity) })
    ] }) }) }),
    /* @__PURE__ */ e.jsxs(a.Card, { className: "locations-movements", children: [
      /* @__PURE__ */ e.jsx(a.CardHeader, { children: /* @__PURE__ */ e.jsx(a.CardTitle, { children: s("Latest stock movements") }) }),
      /* @__PURE__ */ e.jsx(R, { movements: t })
    ] }),
    x === "adjust" && /* @__PURE__ */ e.jsx($, { url: `${d}/adjust`, stock: r, modes: p(c), reasons: p(i), onClose: h }),
    x === "transfer" && /* @__PURE__ */ e.jsx(B, { url: `${d}/transfer`, stock: r, destinations: o, onClose: h })
  ] });
}
function R({ movements: r }) {
  const t = [s("When"), s("Stock change"), s("Stock after"), s("Reason"), s("Order number"), s("Note")];
  return /* @__PURE__ */ e.jsxs(a.Table, { className: "sunrice-resource-table", role: "table", children: [
    /* @__PURE__ */ e.jsx(a.TableHeader, { role: "rowgroup", children: /* @__PURE__ */ e.jsx(a.TableRow, { role: "row", children: t.map((n) => /* @__PURE__ */ e.jsx(a.TableHead, { role: "columnheader", "data-col": "plain", children: n }, n)) }) }),
    /* @__PURE__ */ e.jsxs(a.TableBody, { role: "rowgroup", children: [
      r.map((n) => /* @__PURE__ */ e.jsxs(a.TableRow, { role: "row", children: [
        /* @__PURE__ */ e.jsx(a.TableCell, { role: "cell", "data-col": "title", children: n.when }),
        /* @__PURE__ */ e.jsx(a.TableCell, { role: "cell", "data-col": "field", "data-label": t[1], children: n.change }),
        /* @__PURE__ */ e.jsx(a.TableCell, { role: "cell", "data-col": "field", "data-label": t[2], children: n.after }),
        /* @__PURE__ */ e.jsx(a.TableCell, { role: "cell", "data-col": "field", "data-label": t[3], children: /* @__PURE__ */ e.jsx(a.Badge, { variant: "secondary", children: n.reason }) }),
        /* @__PURE__ */ e.jsx(a.TableCell, { role: "cell", "data-col": "field", "data-label": t[4], children: n.orderHref ? /* @__PURE__ */ e.jsx(b.Link, { href: n.orderHref, className: "locations-link", children: n.order }) : n.order ?? "—" }),
        /* @__PURE__ */ e.jsx(a.TableCell, { role: "cell", "data-col": "field", "data-label": t[5], className: "locations-note", children: n.note ?? "—" })
      ] }, n.id)),
      r.length === 0 && /* @__PURE__ */ e.jsx(a.TableRow, { role: "row", children: /* @__PURE__ */ e.jsx(a.TableCell, { role: "cell", "data-col": "empty", colSpan: t.length, className: "locations-empty", children: s("No changes yet.") }) })
    ] })
  ] });
}
function $({ url: r, stock: t, modes: n, reasons: c, onClose: i }) {
  const o = b.useForm({ mode: "add", quantity: "", reason: "manual", note: "" });
  return /* @__PURE__ */ e.jsxs(D, { title: s("Adjust stock"), stock: t, form: o, url: r, onClose: i, children: [
    /* @__PURE__ */ e.jsx(g, { id: "stock-mode", label: s("Stock change"), choices: n, value: o.data.mode, error: o.errors.mode, onChange: (l) => o.setData("mode", l) }),
    /* @__PURE__ */ e.jsx(N, { value: o.data.quantity, error: o.errors.quantity, onChange: (l) => o.setData("quantity", l) }),
    /* @__PURE__ */ e.jsx(g, { id: "stock-reason", label: s("Reason"), choices: c, value: o.data.reason, error: o.errors.reason, onChange: (l) => o.setData("reason", l) }),
    /* @__PURE__ */ e.jsx(q, { label: s("Note (optional)"), value: o.data.note, error: o.errors.note, onChange: (l) => o.setData("note", l) })
  ] });
}
function B({ url: r, stock: t, destinations: n, onClose: c }) {
  const i = b.useForm({ to: "", quantity: "", note: "" }), o = Object.fromEntries(n.map((l) => [String(l.id), l.name]));
  return /* @__PURE__ */ e.jsxs(D, { title: s("Transfer stock"), stock: t, form: i, url: r, onClose: c, children: [
    /* @__PURE__ */ e.jsx(g, { id: "stock-to", label: s("To location"), choices: o, value: i.data.to, error: i.errors.to, onChange: (l) => i.setData("to", l) }),
    /* @__PURE__ */ e.jsx(N, { value: i.data.quantity, error: i.errors.quantity, onChange: (l) => i.setData("quantity", l) }),
    /* @__PURE__ */ e.jsx(q, { label: s("Reason (optional)"), value: i.data.note, error: i.errors.note, onChange: (l) => i.setData("note", l) })
  ] });
}
function D({ title: r, stock: t, form: n, url: c, onClose: i, children: o }) {
  const [l, d] = y.useState(""), x = (u) => {
    u.preventDefault(), d(""), n.post(c, { preserveScroll: !0, onSuccess: (h) => S(h) === "" ? i() : d(S(h)) });
  };
  return /* @__PURE__ */ e.jsx(a.Dialog, { open: !0, dirty: n.isDirty, onOpenChange: (u) => !u && i(), children: /* @__PURE__ */ e.jsx(a.DialogContent, { children: /* @__PURE__ */ e.jsxs("form", { className: "locations-form", noValidate: !0, onSubmit: x, children: [
    /* @__PURE__ */ e.jsxs(a.DialogHeader, { children: [
      /* @__PURE__ */ e.jsx(a.DialogTitle, { children: r }),
      /* @__PURE__ */ e.jsxs(a.DialogDescription, { children: [
        t.title,
        ". ",
        s("Now: :stock.", { stock: t.quantity })
      ] })
    ] }),
    o,
    l !== "" && /* @__PURE__ */ e.jsx("p", { role: "alert", className: "locations-error", children: l }),
    /* @__PURE__ */ e.jsxs(a.DialogFooter, { children: [
      /* @__PURE__ */ e.jsx(a.DialogClose, { asChild: !0, children: /* @__PURE__ */ e.jsx(a.Button, { type: "button", variant: "outline", children: s("Cancel") }) }),
      /* @__PURE__ */ e.jsx(a.Button, { type: "submit", disabled: n.processing, children: r })
    ] })
  ] }) }) });
}
function g({ id: r, label: t, choices: n, value: c, error: i, onChange: o }) {
  return /* @__PURE__ */ e.jsx(f, { id: r, label: t, error: i, required: !0, children: /* @__PURE__ */ e.jsxs(a.Select, { value: c, onValueChange: o, children: [
    /* @__PURE__ */ e.jsx(a.SelectTrigger, { id: r, "aria-required": !0, "aria-invalid": !!i, "aria-describedby": i && `${r}-error`, children: /* @__PURE__ */ e.jsx(a.SelectValue, { placeholder: "—" }) }),
    /* @__PURE__ */ e.jsx(a.SelectContent, { children: Object.entries(n).map(([l, d]) => /* @__PURE__ */ e.jsx(a.SelectItem, { value: l, children: d }, l)) })
  ] }) });
}
function N({ value: r, error: t, onChange: n }) {
  return /* @__PURE__ */ e.jsx(f, { id: "stock-quantity", label: s("Quantity"), error: t, required: !0, children: /* @__PURE__ */ e.jsx(
    a.Input,
    {
      id: "stock-quantity",
      type: "number",
      step: 1,
      value: r,
      "aria-required": !0,
      "aria-invalid": !!t,
      "aria-describedby": t && "stock-quantity-error",
      onChange: (c) => n(c.target.value)
    }
  ) });
}
function q({ label: r, value: t, error: n, onChange: c }) {
  return /* @__PURE__ */ e.jsx(f, { id: "stock-note", label: r, error: n, children: /* @__PURE__ */ e.jsx(a.Textarea, { id: "stock-note", maxLength: 500, value: t, "aria-invalid": !!n, "aria-describedby": n && "stock-note-error", onChange: (i) => c(i.target.value) }) });
}
function f({ id: r, label: t, error: n, required: c = !1, children: i }) {
  return /* @__PURE__ */ e.jsxs("div", { className: "locations-field", children: [
    /* @__PURE__ */ e.jsxs(a.Label, { htmlFor: r, children: [
      t,
      c && /* @__PURE__ */ e.jsx("span", { "aria-hidden": "true", className: "locations-required", children: "*" })
    ] }),
    i,
    n && /* @__PURE__ */ e.jsx("p", { id: `${r}-error`, role: "alert", className: "locations-error", children: n })
  ] });
}
function j({ label: r, children: t }) {
  return /* @__PURE__ */ e.jsxs("div", { children: [
    /* @__PURE__ */ e.jsx("dt", { children: r }),
    /* @__PURE__ */ e.jsx("dd", { children: t || "—" })
  ] });
}
v({ pages: { "Locations/Stock": O } });
