import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function Dashboard({ stats }) {
    return (
        <AuthenticatedLayout header="Admin Dashboard">
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <h2 className="text-2xl font-semibold text-gray-800 mb-6">
                                Platform Statistics
                            </h2>
                            
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div className="bg-blue-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-blue-600">
                                        {stats.total_users}
                                    </div>
                                    <div className="text-gray-600 mt-2">Total Users</div>
                                </div>
                                
                                <div className="bg-green-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-green-600">
                                        {stats.total_vendors}
                                    </div>
                                    <div className="text-gray-600 mt-2">Total Vendors</div>
                                </div>
                                
                                <div className="bg-purple-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-purple-600">
                                        {stats.total_buyers}
                                    </div>
                                    <div className="text-gray-600 mt-2">Total Buyers</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
