import React from "react";
import LandingLayout from "@/layouts/landing-layout";
import { IconCalendar, IconArrowLeft, IconDownload } from "@tabler/icons-react";
import { Link } from "@inertiajs/react";

export default function DetailArtikel({ data, auth }) {
    return (
        <LandingLayout auth={auth} title={data.title}>
            <div className="max-w-4xl mx-auto px-4 py-12">
                <Link
                    href={route("landing.artikel")}
                    className="flex items-center gap-2 text-gray-500 hover:text-blue-600 mb-6"
                >
                    <IconArrowLeft size={18} /> Kembali ke Artikel
                </Link>

                <h1 className="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                    {data.title}
                </h1>
                <div className="flex items-center gap-4 text-sm text-gray-500 mb-8 border-b pb-4">
                    <span className="bg-blue-100 text-blue-800 px-3 py-1 rounded-full font-bold text-xs">
                        {data.category}
                    </span>
                    <span className="flex items-center gap-1">
                        <IconCalendar size={16} />{" "}
                        {new Date(data.created_at).toLocaleDateString()}
                    </span>
                </div>

                <div className="prose prose-lg max-w-none text-gray-700 whitespace-pre-line mb-10">
                    {data.content}
                </div>

                {data.attachment_url && (
                    <div className="bg-gray-50 p-4 rounded-lg border border-gray-200 flex justify-between items-center">
                        <span className="font-semibold text-gray-700">
                            Lampiran Dokumen
                        </span>
                        <a
                            href={data.attachment_url}
                            target="_blank"
                            className="flex items-center gap-2 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700" rel="noreferrer"
                        >
                            <IconDownload size={18} /> Download / Lihat
                        </a>
                    </div>
                )}
            </div>
        </LandingLayout>
    );
}
