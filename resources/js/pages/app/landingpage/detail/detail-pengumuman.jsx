import React from "react";
import LandingLayout from "@/layouts/landing-layout";
import { IconArrowLeft, IconClock } from "@tabler/icons-react";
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

export default function DetailPengumuman({ auth, data }) {
    return (
        <LandingLayout
            auth={auth}
            activeMenu="pengumuman"
            title={`${data.judul} - Pengumuman`}
        >
            <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Back Button */}
                <Link
                    href={route("landing.pengumuman")}
                    className="inline-flex items-center gap-2 text-orange-600 hover:text-orange-800 mb-6 transition-colors"
                >
                    <IconArrowLeft size={20} />
                    Kembali ke Pengumuman
                </Link>

                {/* Header */}
                <div className="mb-6">
                    <h1 className="text-3xl md:text-4xl font-bold text-gray-900 mb-3">
                        {data.judul}
                    </h1>

                    <div className="flex items-center gap-4 text-sm text-gray-600">
                        <div className="flex items-center gap-1">
                            <IconClock size={16} />{" "}
                            {formatDate(data.expired_date)}
                        </div>
                    </div>
                </div>

                {/* Image */}
                {data.gambar_path && (
                    <div className="mb-8">
                        <img
                            src={`/storage/${data.gambar_path}`}
                            alt={data.judul}
                            className="w-full h-auto max-h-96 object-cover rounded-lg shadow-lg"
                        />
                    </div>
                )}

                {/* Content */}
                <div className="prose prose-lg max-w-none">
                    <div
                        className="text-gray-700 leading-relaxed whitespace-pre-line"
                        dangerouslySetInnerHTML={{ __html: data.isi }}
                    />
                </div>
            </div>
        </LandingLayout>
    );
}
