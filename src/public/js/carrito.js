/* ==========================================================
   COMVERZA · Carrito de compras (localStorage)
   - Botón «Agregar» en las tarjetas de producto
   - Contador en la barra de navegación
   El checkout (/checkout) lee este carrito y el servidor vuelve a
   validar precios y existencias antes de cobrar con PayPal.
========================================================== */
(function () {
    "use strict";

    const CLAVE = "comverza.carrito";

    const leer = () => {
        try { return JSON.parse(localStorage.getItem(CLAVE)) || {}; } catch (e) { return {}; }
    };
    const guardar = c => {
        try { localStorage.setItem(CLAVE, JSON.stringify(c)); } catch (e) { /* modo privado */ }
        pintarContador();
        document.dispatchEvent(new CustomEvent("carrito:cambio", { detail: c }));
    };

    const Carrito = {
        items: leer,
        cantidad: () => Object.values(leer()).reduce((a, b) => a + b, 0),
        agregar(id, n = 1, max = 999) {
            const c = leer();
            c[id] = Math.min(max, (c[id] || 0) + n);
            guardar(c);
        },
        fijar(id, n) {
            const c = leer();
            if (n > 0) c[id] = n; else delete c[id];
            guardar(c);
        },
        quitar(id) { Carrito.fijar(id, 0); },
        vaciar() { guardar({}); },
    };
    window.COMVERZA_Carrito = Carrito;

    function pintarContador() {
        const n = Carrito.cantidad();
        document.querySelectorAll("[data-cart-count]").forEach(el => {
            el.textContent = n;
            el.hidden = n === 0;
        });
    }

    function aviso(texto) {
        let t = document.getElementById("cartToast");
        if (!t) {
            t = document.createElement("div");
            t.id = "cartToast";
            t.className = "cart-toast";
            t.setAttribute("role", "status");
            document.body.appendChild(t);
        }
        t.innerHTML = texto;
        t.classList.add("show");
        clearTimeout(t._timer);
        t._timer = setTimeout(() => t.classList.remove("show"), 2600);
    }

    // Botones «Agregar» (las tarjetas se pintan dinámicamente desde la API)
    document.addEventListener("click", e => {
        const b = e.target.closest("[data-add-cart]");
        if (!b) return;
        const id = b.dataset.addCart, max = Number(b.dataset.stock || 999);
        const actual = Carrito.items()[id] || 0;
        if (actual >= max) {
            aviso(`Ya tienes las ${max} piezas disponibles en tu carrito.`);
            return;
        }
        Carrito.agregar(id, 1, max);
        b.classList.add("added");
        setTimeout(() => b.classList.remove("added"), 900);
        aviso(`✓ <b>${b.dataset.nombre || "Producto"}</b> agregado. <a href="${window.COMVERZA_CHECKOUT || "/checkout"}">Ir a pagar →</a>`);
    });

    window.addEventListener("storage", e => { if (e.key === CLAVE) pintarContador(); });
    document.addEventListener("DOMContentLoaded", pintarContador);
})();
