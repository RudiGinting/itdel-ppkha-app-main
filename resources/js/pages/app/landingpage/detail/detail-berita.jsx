import React from "react";
import LandingLayout from "@/layouts/landing-layout";
import { IconArrowLeft, IconCalendar, IconUser } from "@tabler/icons-react";
import { Link } from "@inertiajs/react";

// Helper Format Tanggal
const formatDate = (dateString) => {
    if (!dateString) return "-";
    return new Date(dateString).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

// Strip HTML tags to plain text
const stripHtml = (html) => {
    if (!html) return "";
    if (typeof window === "undefined") {
        // server-side fallback: remove tags via regex
        return String(html).replace(/<[^>]*>/g, "");
    }
    const tmp = document.createElement("div");
    tmp.innerHTML = html;
    return tmp.textContent || tmp.innerText || "";
};

export default function DetailBerita({ auth, data }) {
    return (
        <LandingLayout
            auth={auth}
            activeMenu="berita"
            title={`${data.judul} - Berita`}
        >
            <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Back Button */}
                <Link
                    href={route("landing.berita")}
                    className="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 mb-6 transition-colors"
                >
                    <IconArrowLeft size={20} />
                    Kembali ke Berita
                </Link>

                {/* Article Header */}
                <div className="mb-8">
                    <h1 className="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                        {data.judul}
                    </h1>

                    <div className="flex flex-wrap items-center gap-4 text-sm text-gray-600">
                        <div className="flex items-center gap-1">
                            <IconCalendar size={16} />
                            {formatDate(data.tanggal)}
                        </div>
                        {data.author && (
                            <div className="flex items-center gap-1">
                                <IconUser size={16} />
                                {data.author}
                            </div>
                        )}
                    </div>
                </div>

                {/* Featured Image */}
                {data.gambar && (
                    <div className="mb-8">
                        <img
                            src={`/storage/${data.gambar}`}
                            alt={data.judul}
                            className="w-full h-auto max-h-96 object-cover rounded-lg shadow-lg"
                        />
                    </div>
                )}

                {/* Article Content (plain text, strip HTML tags) */}
                <div className="prose prose-lg max-w-none">
                    <div className="text-gray-700 leading-relaxed whitespace-pre-line">
                        {stripHtml(data.isi)}
                    </div>
                </div>
            </div>
        </LandingLayout>
    );
}
