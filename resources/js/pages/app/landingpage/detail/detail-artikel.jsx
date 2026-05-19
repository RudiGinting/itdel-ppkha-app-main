import React from "react";
import LandingLayout from "@/layouts/landing-layout";
import {
    IconArrowLeft,
    IconCalendar,
    IconTag,
    IconDownload,
} from "@tabler/icons-react";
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

export default function DetailArtikel({ auth, data }) {
    return (
        <LandingLayout
            auth={auth}
            activeMenu="artikel"
            title={`${data.title} - Artikel`}
        >
            <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Back Button */}
                <Link
                    href={route("landing.artikel")}
                    className="inline-flex items-center gap-2 text-emerald-600 hover:text-emerald-800 mb-6 transition-colors"
                >
                    <IconArrowLeft size={20} />
                    Kembali ke Artikel
                </Link>

                {/* Article Header */}
                <div className="mb-8">
                    <h1 className="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                        {data.title}
                    </h1>

                    <div className="flex flex-wrap items-center gap-4 text-sm text-gray-600">
                        <div className="flex items-center gap-1">
                            <IconCalendar size={16} />
                            {formatDate(data.created_at)}
                        </div>
                        {data.category && (
                            <div className="flex items-center gap-1">
                                <IconTag size={16} />
                                {data.category}
                            </div>
                        )}
                    </div>
                </div>

                {/* Attachment */}
                {data.attachment_url && (
                    <div className="mb-8 p-4 bg-gray-50 rounded-lg border">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <IconDownload
                                    size={20}
                                    className="text-gray-600"
                                />
                                <span className="text-sm text-gray-700">
                                    Lampiran Artikel
                                </span>
                            </div>
                            <a
                                href={data.attachment_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="text-blue-600 hover:text-blue-800 text-sm font-medium"
                            >
                                Unduh
                            </a>
                        </div>
                    </div>
                )}

                {/* Article Content */}
                <div className="prose prose-lg max-w-none">
                    <div
                        className="text-gray-700 leading-relaxed whitespace-pre-line"
                        dangerouslySetInnerHTML={{ __html: data.content }}
                    />
                </div>
            </div>
        </LandingLayout>
    );
}
