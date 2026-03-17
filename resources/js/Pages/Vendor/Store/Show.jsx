import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Show({ store }) {
    const getStatusColor = (status) => {
        switch (status) {
            case 'approved':
                return 'bg-green-100 text-green-800';
            case 'pending':
                return 'bg-yellow-100 text-yellow-800';
            case 'rejected':
                return 'bg-red-100 text-red-800';
            default:
                return 'bg-gray-100 text-gray-800';
        }
    };

    const getStatusText = (status) => {
        switch (status) {
            case 'approved':
                return 'Approved';
            case 'pending':
                return 'Pending Approval';
            case 'rejected':
                return 'Rejected';
            default:
                return status;
        }
    };

    return (
        <AuthenticatedLayout header="My Store">
            <Head title="My Store" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            {/* Store Status */}
                            <div className="mb-6">
                                <span className={`inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${getStatusColor(store.status)}`}>
                                    {getStatusText(store.status)}
                                </span>
                            </div>

                            {/* Store Banner */}
                            {store.banner_url && (
                                <div className="mb-6">
                                    <img 
                                        src={store.banner_url} 
                                        alt={`${store.name} banner`} 
                                        className="w-full h-48 object-cover rounded-lg"
                                    />
                                </div>
                            )}

                            {/* Store Info */}
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                                <div className="md:col-span-2">
                                    <div className="flex items-center mb-4">
                                        {store.logo_url && (
                                            <img 
                                                src={store.logo_url} 
                                                alt={`${store.name} logo`} 
                                                className="h-16 w-16 object-cover rounded-lg mr-4"
                                            />
                                        )}
                                        <div>
                                            <h1 className="text-2xl font-bold text-gray-900">{store.name}</h1>
                                            <p className="text-sm text-gray-500">Store URL: /shop/{store.slug}</p>
                                        </div>
                                    </div>
                                    
                                    {store.description && (
                                        <div className="mb-4">
                                            <h3 className="text-lg font-semibold text-gray-800 mb-2">Description</h3>
                                            <p className="text-gray-600">{store.description}</p>
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-4">
                                    <div className="bg-gray-50 p-4 rounded-lg">
                                        <h3 className="text-sm font-medium text-gray-500">Commission Rate</h3>
                                        <p className="text-2xl font-bold text-gray-900">{store.commission_rate}%</p>
                                    </div>
                                    
                                    <div className="bg-gray-50 p-4 rounded-lg">
                                        <h3 className="text-sm font-medium text-gray-500">Created</h3>
                                        <p className="text-sm text-gray-900">{new Date(store.created_at).toLocaleDateString()}</p>
                                    </div>
                                </div>
                            </div>

                            {/* Status Messages */}
                            {store.status === 'pending' && (
                                <div className="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                                    <div className="flex">
                                        <div className="flex-shrink-0">
                                            <svg className="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                                <path fillRule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clipRule="evenodd" />
                                            </svg>
                                        </div>
                                        <div className="ml-3">
                                            <h3 className="text-sm font-medium text-yellow-800">
                                                Store Pending Approval
                                            </h3>
                                            <div className="mt-2 text-sm text-yellow-700">
                                                <p>
                                                    Your store is currently pending review by our admin team. 
                                                    This typically takes 24-48 hours. You'll receive an email once approved.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {store.status === 'approved' && (
                                <div className="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                                    <div className="flex">
                                        <div className="flex-shrink-0">
                                            <svg className="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                                <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                                            </svg>
                                        </div>
                                        <div className="ml-3">
                                            <h3 className="text-sm font-medium text-green-800">
                                                Store Approved!
                                            </h3>
                                            <div className="mt-2 text-sm text-green-700">
                                                <p>
                                                    Congratulations! Your store is now live and available to customers. 
                                                    You can start adding products to your store.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {store.status === 'rejected' && (
                                <div className="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                                    <div className="flex">
                                        <div className="flex-shrink-0">
                                            <svg className="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                                <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clipRule="evenodd" />
                                            </svg>
                                        </div>
                                        <div className="ml-3">
                                            <h3 className="text-sm font-medium text-red-800">
                                                Store Rejected
                                            </h3>
                                            <div className="mt-2 text-sm text-red-700">
                                                <p>
                                                    Your store application was rejected. Please review the requirements and try again.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {/* Actions */}
                            <div className="flex justify-end space-x-3">
                                {store.status !== 'approved' && (
                                    <Link
                                        href={route('vendor.store.edit', store)}
                                        className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                                    >
                                        Edit Store
                                    </Link>
                                )}
                                
                                {store.status === 'approved' && (
                                    <a
                                        href={store.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 active:bg-green-900 focus:outline-none focus:border-green-900 focus:ring focus:ring-green-300 disabled:opacity-25 transition ease-in-out duration-150"
                                    >
                                        View Store
                                    </a>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
