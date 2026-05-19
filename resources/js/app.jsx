import "../css/app.css";
import "./bootstrap";

import { createInertiaApp } from "@inertiajs/react";
import { createRoot } from "react-dom/client";
import { ThemeProvider } from "./providers/theme-provider";
import { Ziggy } from "./ziggy.js";

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob("./pages/**/*.jsx", { eager: true });

        const attempts = [];

        // Exact path (what controller usually sends)
        const exact = `./pages/${name}.jsx`;
        attempts.push(exact);

        // Lowercase each segment (common when files/folders are all-lowercase)
        const lower = `./pages/${name
            .split("/")
            .map((s) => s.toLowerCase())
            .join("/")}.jsx`;
        attempts.push(lower);

        // Also try last segment lowercased only (e.g. Artikel-page -> artikel-page)
        const parts = name.split("/");
        const lastLower = `./pages/${parts
            .slice(0, -1)
            .concat(parts[parts.length - 1].toLowerCase())
            .join("/")}.jsx`;
        attempts.push(lastLower);

        // Debug logs
        console.log("------------------------------------------------");
        console.log("1. Controller Request Nama:", name);
        console.log("2. Sistem Mencari (attempts):");
        attempts.forEach((a) => console.log("   -", a));

        // Find first match
        const found = attempts.map((p) => pages[p]).find(Boolean);

        if (found) {
            console.log(
                "✅ STATUS: FILE DITEMUKAN! ->",
                Object.keys(pages).find((k) => pages[k] === found)
            );
            console.log("------------------------------------------------");
            return found.default || found;
        }

        console.log("❌ STATUS: FILE TIDAK ADA / GAGAL DITEMUKAN");
        console.log("📂 Daftar file yang tersedia di folder 'pages':");
        console.table(Object.keys(pages));
        console.log("------------------------------------------------");

        // Jika tidak ditemukan, berikan error yang jelas agar tidak menghasilkan
        // `Cannot read properties of undefined (reading 'default')` di console.
        throw new Error(
            `Inertia page not found. Tried: ${attempts.join(", ")}`
        );
    },
    // resolve: (name) => {
    //     const pages = import.meta.glob("./pages/**/*.jsx", { eager: true });
    //     return pages[`./pages/${name}.jsx`];
    // },
    setup({ el, App, props }) {
        // Inject Ziggy routes to props — prefer server-provided routes and
        // merge with local Ziggy defaults. This prevents overwriting the
        // server-generated route list which may be more up-to-date.
        const serverZiggy = props.initialPage.props.ziggy || {};
        props.initialPage.props.ziggy = {
            ...serverZiggy,
            ...Ziggy,
            location: new URL(Ziggy.url).href,
        };

        createRoot(el).render(
            <ThemeProvider>
                <App {...props} />
            </ThemeProvider>
        );
    },
});
