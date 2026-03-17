import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function Dashboard({ stats }) {
    return (
        <AuthenticatedLayout header="Buyer Dashboard">
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6 bg-white border-b border-gray-200">
                            <h2 className="text-2xl font-semibold text-gray-800 mb-6">
                                Shopping Overview
                            </h2>
                            
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div className="bg-pink-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-pink-600">
                                        {stats.total_orders}
                                    </div>
                                    <div className="text-gray-600 mt-2">Total Orders</div>
                                </div>
                                
                                <div className="bg-cyan-50 p-6 rounded-lg">
                                    <div className="text-3xl font-bold text-cyan-600">
                                        {stats.total_cart_items}
                                    </div>
                                    <div className="text-gray-600 mt-2">Items in Cart</div>
                                </div>
                            </div>
                            
                            <div className="mt-8">
                                <h3 className="text-lg font-semibold text-gray-800 mb-4">
                                    Recent Orders
                                </h3>
                                {stats.recent_orders.length > 0 ? (
                                    <div className="space-y-3">
                                        {stats.recent_orders.map((order) => (
                                            <div key={order.id} className="p-4 bg-gray-50 rounded-lg">
                                                <div className="flex justify-between items-center">
                                                    <div>
                                                        <span className="font-medium">Order #{order.id}</span>
                                                        <span className="ml-2 text-sm text-gray-500">
                                                            {order.created_at}
                                                        </span>
                                                    </div>
                                                    <div className="font-semibold">
                                                        ${order.total}
                                                    </div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <div className="p-4 bg-gray-50 rounded-lg text-center text-gray-500">
                                        No orders yet. Start shopping to see your orders here!
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
