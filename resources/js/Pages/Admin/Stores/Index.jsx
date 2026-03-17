import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Index({ stores, filters }) {
    const { url } = usePage();
    const [statusFilter, setStatusFilter] = useState(filters.status || '');

    const handleFilterChange = (e) => {
        setStatusFilter(e.target.value);
        const params = new URLSearchParams(window.location.search);
        if (e.target.value) {
            params.set('status', e.target.value);
        } else {
            params.delete('status');
        }
        window.location.href = `${window.location.pathname}?${params.toString()}`;
    };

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

    return (
        <AuthenticatedLayout header="Store Management">
            <Head title="Store Management" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            {/* Filters */}
                            <div className="mb-6">
                                <div className="flex items-center space-x-4">
                                    <div>
                                        <label htmlFor="status" className="block text-sm font-medium text-gray-700">
                                            Filter by Status
                                        </label>
                                        <select
                                            id="status"
                                            value={statusFilter}
                                            onChange={handleFilterChange}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        >
                                            <option value="">All Stores</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {/* Stores Table */}
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-gray-200">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Store
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Owner
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Status
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Commission
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Created
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="bg-white divide-y divide-gray-200">
                                        {stores.data.length > 0 ? (
                                            stores.data.map((store) => (
                                                <tr key={store.id}>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <div className="flex items-center">
                                                            {store.logo_url && (
                                                                <img 
                                                                    src={store.logo_url} 
                                                                    alt={store.name} 
                                                                    className="h-10 w-10 object-cover rounded-full mr-3"
                                                                />
                                                            )}
                                                            <div>
                                                                <div className="text-sm font-medium text-gray-900">
                                                                    {store.name}
                                                                </div>
                                                                <div className="text-sm text-gray-500">
                                                                    /shop/{store.slug}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <div className="text-sm text-gray-900">
                                                            {store.user.name}
                                                        </div>
                                                        <div className="text-sm text-gray-500">
                                                            {store.user.email}
                                                        </div>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getStatusColor(store.status)}`}>
                                                            {store.status.charAt(0).toUpperCase() + store.status.slice(1)}
                                                        </span>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                        {store.commission_rate}%
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        {new Date(store.created_at).toLocaleDateString()}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                        <div className="flex space-x-2">
                                                            <Link
                                                                href={route('admin.stores.show', store)}
                                                                className="text-blue-600 hover:text-blue-900"
                                                            >
                                                                View
                                                            </Link>
                                                            
                                                            {store.status === 'pending' && (
                                                                <>
                                                                    <form
                                                                        method="POST"
                                                                        action={route('admin.stores.approve', store)}
                                                                        className="inline"
                                                                    >
                                                                        <button
                                                                            type="submit"
                                                                            className="text-green-600 hover:text-green-900"
                                                                        >
                                                                            Approve
                                                                        </button>
                                                                    </form>
                                                                    
                                                                    <button
                                                                        onClick={() => {
                                                                            if (confirm('Are you sure you want to reject this store?')) {
                                                                                const reason = prompt('Please provide rejection reason:');
                                                                                if (reason) {
                                                                                    const form = document.createElement('form');
                                                                                    form.method = 'POST';
                                                                                    form.action = route('admin.stores.reject', store);
                                                                                    
                                                                                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                                                                                    const csrfInput = document.createElement('input');
                                                                                    csrfInput.type = 'hidden';
                                                                                    csrfInput.name = '_token';
                                                                                    csrfInput.value = csrfToken;
                                                                                    
                                                                                    const reasonInput = document.createElement('input');
                                                                                    reasonInput.type = 'hidden';
                                                                                    reasonInput.name = 'rejection_reason';
                                                                                    reasonInput.value = reason;
                                                                                    
                                                                                    form.appendChild(csrfInput);
                                                                                    form.appendChild(reasonInput);
                                                                                    document.body.appendChild(form);
                                                                                    form.submit();
                                                                                }
                                                                            }
                                                                        }}
                                                                        className="text-red-600 hover:text-red-900"
                                                                    >
                                                                        Reject
                                                                    </button>
                                                                </>
                                                            )}
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))
                                        ) : (
                                            <tr>
                                                <td colSpan="6" className="px-6 py-4 text-center text-gray-500">
                                                    No stores found
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            {/* Pagination */}
                            {stores.links && stores.links.length > 3 && (
                                <div className="mt-6">
                                    <div className="flex justify-between">
                                        <div className="text-sm text-gray-700">
                                            Showing {stores.from} to {stores.to} of {stores.total} results
                                        </div>
                                        <div className="flex space-x-2">
                                            {stores.links.map((link, index) => (
                                                <Link
                                                    key={index}
                                                    href={link.url || '#'}
                                                    className={`px-3 py-1 text-sm rounded ${
                                                        link.active
                                                            ? 'bg-blue-600 text-white'
                                                            : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50'
                                                    } ${!link.url ? 'opacity-50 cursor-not-allowed' : ''}`}
                                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                                />
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
