import React from 'react';
import { Head } from '@inertiajs/react';

export default function Show({ store }) {
    return (
        <>
            <Head title={`${store.name} - Store`} />

            <div className="min-h-screen bg-gray-100">
                {/* Store Banner */}
                {store.banner_url && (
                    <div className="relative h-64 bg-gray-300">
                        <img 
                            src={store.banner_url} 
                            alt={`${store.name} banner`} 
                            className="w-full h-full object-cover"
                        />
                        <div className="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center">
                            <div className="text-center text-white">
                                <h1 className="text-4xl font-bold mb-2">{store.name}</h1>
                                <p className="text-lg">Welcome to our store!</p>
                            </div>
                        </div>
                    </div>
                )}

                {/* Store Info */}
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                    <div className="bg-white shadow-lg rounded-lg overflow-hidden">
                        <div className="p-6">
                            {/* Store Header */}
                            <div className="flex items-center mb-6">
                                {store.logo_url && (
                                    <img 
                                        src={store.logo_url} 
                                        alt={`${store.name} logo`} 
                                        className="h-16 w-16 object-cover rounded-lg mr-4"
                                    />
                                )}
                                <div>
                                    <h2 className="text-2xl font-bold text-gray-900">{store.name}</h2>
                                    <p className="text-gray-600">Verified Store • Commission: {store.commission_rate}%</p>
                                </div>
                            </div>

                            {/* Store Description */}
                            {store.description && (
                                <div className="mb-6">
                                    <h3 className="text-lg font-semibold text-gray-800 mb-2">About This Store</h3>
                                    <p className="text-gray-600 leading-relaxed">{store.description}</p>
                                </div>
                            )}

                            {/* Store Stats */}
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                                <div className="bg-blue-50 p-4 rounded-lg text-center">
                                    <div className="text-2xl font-bold text-blue-600">0</div>
                                    <div className="text-sm text-gray-600">Products</div>
                                </div>
                                <div className="bg-green-50 p-4 rounded-lg text-center">
                                    <div className="text-2xl font-bold text-green-600">0</div>
                                    <div className="text-sm text-gray-600">Orders</div>
                                </div>
                                <div className="bg-purple-50 p-4 rounded-lg text-center">
                                    <div className="text-2xl font-bold text-purple-600">5.0</div>
                                    <div className="text-sm text-gray-600">Rating</div>
                                </div>
                            </div>

                            {/* Owner Info */}
                            <div className="border-t pt-6">
                                <h3 className="text-lg font-semibold text-gray-800 mb-4">Store Owner</h3>
                                <div className="flex items-center">
                                    <div className="bg-gray-200 h-12 w-12 rounded-full flex items-center justify-center mr-3">
                                        <span className="text-gray-600 font-semibold">
                                            {store.user.name.charAt(0).toUpperCase()}
                                        </span>
                                    </div>
                                    <div>
                                        <div className="font-medium text-gray-900">{store.user.name}</div>
                                        <div className="text-sm text-gray-500">Member since {new Date(store.user.created_at).getFullYear()}</div>
                                    </div>
                                </div>
                            </div>

                            {/* Products Section (Placeholder) */}
                            <div className="border-t pt-6 mt-6">
                                <h3 className="text-lg font-semibold text-gray-800 mb-4">Products</h3>
                                <div className="text-center py-8 bg-gray-50 rounded-lg">
                                    <div className="text-gray-400 mb-2">
                                        <svg className="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                        </svg>
                                    </div>
                                    <p className="text-gray-600">No products available yet</p>
                                    <p className="text-sm text-gray-500 mt-1">This store hasn't added any products yet</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
