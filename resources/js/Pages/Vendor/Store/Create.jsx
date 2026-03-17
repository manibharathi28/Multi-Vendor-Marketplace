import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Create({ canCreateStore }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        description: '',
        commission_rate: '10.00',
        logo: null,
        banner: null,
    });

    const [logoPreview, setLogoPreview] = useState(null);
    const [bannerPreview, setBannerPreview] = useState(null);

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('vendor.store.store'), {
            onSuccess: () => reset(),
        });
    };

    const handleLogoChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            setData('logo', file);
            setLogoPreview(URL.createObjectURL(file));
        }
    };

    const handleBannerChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            setData('banner', file);
            setBannerPreview(URL.createObjectURL(file));
        }
    };

    if (!canCreateStore) {
        return (
            <AuthenticatedLayout header="Create Store">
                <Head title="Create Store" />
                
                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6 bg-white border-b border-gray-200">
                                <div className="text-center">
                                    <h2 className="text-2xl font-semibold text-gray-800 mb-4">
                                        Store Already Exists
                                    </h2>
                                    <p className="text-gray-600 mb-6">
                                        You can only have one store. Please manage your existing store.
                                    </p>
                                    <Link
                                        href={route('vendor.store.index')}
                                        className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                                    >
                                        Manage Your Store
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </AuthenticatedLayout>
        );
    }

    return (
        <AuthenticatedLayout header="Create Your Store">
            <Head title="Create Store" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <form onSubmit={handleSubmit}>
                                <div className="space-y-6">
                                    {/* Store Name */}
                                    <div>
                                        <label htmlFor="name" className="block text-sm font-medium text-gray-700">
                                            Store Name *
                                        </label>
                                        <input
                                            type="text"
                                            id="name"
                                            value={data.name}
                                            onChange={(e) => setData('name', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                            required
                                        />
                                        {errors.name && (
                                            <p className="mt-2 text-sm text-red-600">{errors.name}</p>
                                        )}
                                    </div>

                                    {/* Description */}
                                    <div>
                                        <label htmlFor="description" className="block text-sm font-medium text-gray-700">
                                            Description
                                        </label>
                                        <textarea
                                            id="description"
                                            value={data.description}
                                            onChange={(e) => setData('description', e.target.value)}
                                            rows={4}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        />
                                        {errors.description && (
                                            <p className="mt-2 text-sm text-red-600">{errors.description}</p>
                                        )}
                                    </div>

                                    {/* Commission Rate */}
                                    <div>
                                        <label htmlFor="commission_rate" className="block text-sm font-medium text-gray-700">
                                            Commission Rate (%)
                                        </label>
                                        <input
                                            type="number"
                                            id="commission_rate"
                                            value={data.commission_rate}
                                            onChange={(e) => setData('commission_rate', e.target.value)}
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        />
                                        {errors.commission_rate && (
                                            <p className="mt-2 text-sm text-red-600">{errors.commission_rate}</p>
                                        )}
                                    </div>

                                    {/* Logo */}
                                    <div>
                                        <label htmlFor="logo" className="block text-sm font-medium text-gray-700">
                                            Store Logo
                                        </label>
                                        <input
                                            type="file"
                                            id="logo"
                                            onChange={handleLogoChange}
                                            accept="image/*"
                                            className="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                        />
                                        {logoPreview && (
                                            <div className="mt-2">
                                                <img src={logoPreview} alt="Logo preview" className="h-20 w-20 object-cover rounded" />
                                            </div>
                                        )}
                                        {errors.logo && (
                                            <p className="mt-2 text-sm text-red-600">{errors.logo}</p>
                                        )}
                                    </div>

                                    {/* Banner */}
                                    <div>
                                        <label htmlFor="banner" className="block text-sm font-medium text-gray-700">
                                            Store Banner
                                        </label>
                                        <input
                                            type="file"
                                            id="banner"
                                            onChange={handleBannerChange}
                                            accept="image/*"
                                            className="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                        />
                                        {bannerPreview && (
                                            <div className="mt-2">
                                                <img src={bannerPreview} alt="Banner preview" className="h-32 w-full object-cover rounded" />
                                            </div>
                                        )}
                                        {errors.banner && (
                                            <p className="mt-2 text-sm text-red-600">{errors.banner}</p>
                                        )}
                                    </div>

                                    {/* Submit Button */}
                                    <div className="flex justify-end">
                                        <button
                                            type="submit"
                                            disabled={processing}
                                            className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                                        >
                                            {processing ? 'Submitting...' : 'Submit Store for Approval'}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
