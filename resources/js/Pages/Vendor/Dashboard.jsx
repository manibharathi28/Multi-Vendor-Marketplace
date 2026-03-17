import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function Dashboard({ stats }) {
    return (
        <AuthenticatedLayout header="Vendor Dashboard">
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <h2 className="text-2xl font-semibold text-gray-800 mb-6">
                                Store Statistics
                            </h2>
                            
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div className="bg-orange-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-orange-600">
                                        {stats.total_products}
                                    </div>
                                    <div className="text-gray-600 mt-2">Total Products</div>
                                </div>
                                
                                <div className="bg-teal-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-teal-600">
                                        {stats.total_orders}
                                    </div>
                                    <div className="text-gray-600 mt-2">Total Orders</div>
                                </div>
                                
                                <div className="bg-indigo-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-indigo-600">
                                        ${stats.total_revenue}
                                    </div>
                                    <div className="text-gray-600 mt-2">Total Revenue</div>
                                </div>
                            </div>
                            
                            <div className="mt-8 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                                <p className="text-yellow-800">
                                    <strong>Welcome to your vendor dashboard!</strong> 
                                    Start by setting up your store and adding products.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
