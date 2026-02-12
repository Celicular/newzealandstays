import React, { useState, useEffect } from 'react';
import { motion, AnimatePresence } from 'motion/react';
import { X, Search, Loader } from 'lucide-react';
import { getBookings } from '../../api/axiosClient';
import BookingCard from './BookingCard';
import BookingDetailView from './BookingDetailView';

export default function BookingsModal({ isOpen, onClose }) {
  const [bookings, setBookings] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [selectedBookingId, setSelectedBookingId] = useState(null);
  const [filterType, setFilterType] = useState('all');
  const [searchTerm, setSearchTerm] = useState('');

  // Fetch bookings on mount or when filter changes
  useEffect(() => {
    if (isOpen && !selectedBookingId) {
      fetchBookings();
    }
  }, [isOpen, filterType, selectedBookingId]);

  const fetchBookings = async () => {
    try {
      setLoading(true);
      setError(null);
      const response = await getBookings(filterType);
      console.log('Bookings API Response:', response);
      
      // Handle both response.data.bookings and response.bookings (depending on axios config)
      const bookingsData = response.data?.bookings || response.bookings;
      console.log('Bookings Array:', bookingsData);
      
      if (bookingsData && Array.isArray(bookingsData)) {
        console.log('Setting bookings:', bookingsData);
        setBookings(bookingsData);
      } else {
        console.error('Invalid response structure:', response);
        setError('Failed to load bookings');
      }
    } catch (err) {
      console.error('Booking fetch error:', err);
      setError('Error loading bookings');
    } finally {
      setLoading(false);
    }
  };

  // Filter bookings based on search term
  const filteredBookings = bookings.filter(booking =>
    booking.property_name?.toLowerCase().includes(searchTerm.toLowerCase()) ||
    booking.host_name?.toLowerCase().includes(searchTerm.toLowerCase())
  );

  const filterOptions = [
    { value: 'all', label: 'All Bookings' },
    { value: 'pending', label: 'Pending' },
    { value: 'confirmed', label: 'Confirmed' },
    { value: 'completed', label: 'Completed' },
    { value: 'cancelled', label: 'Cancelled' },
  ];

  const handleViewDetails = (bookingId) => {
    setSelectedBookingId(bookingId);
  };

  const handleBackFromDetails = () => {
    setSelectedBookingId(null);
    fetchBookings(); // Refresh bookings when returning
  };

  const handleClose = () => {
    setSelectedBookingId(null);
    onClose();
  };

  return (
    <AnimatePresence>
      {isOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
          {/* Backdrop */}
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={handleClose}
            className="absolute inset-0 bg-black/50 dark:bg-black/70"
          />

          {/* Modal */}
          <motion.div
            initial={{ opacity: 0, scale: 0.95, y: 20 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 20 }}
            transition={{ duration: 0.3 }}
            className="relative w-full max-w-4xl max-h-[90vh] bg-background rounded-xl shadow-2xl flex flex-col"
          >
            {/* Header */}
            <div className="flex items-center justify-between p-6 border-b border-border">
              <h1 className="text-2xl font-serif text-foreground">
                {selectedBookingId ? '' : 'My Bookings'}
              </h1>
              <button
                onClick={handleClose}
                className="p-2 hover:bg-muted rounded-lg transition-colors"
                title="Close"
              >
                <X className="w-5 h-5 text-foreground" />
              </button>
            </div>

            {/* Content */}
            <div className="flex-1 overflow-hidden flex">
              <AnimatePresence mode="wait">
                {selectedBookingId ? (
                  <div key="detail" className="w-full overflow-hidden">
                    <div className="h-full overflow-y-auto px-6 scrollbar-thin">
                      <BookingDetailView
                        bookingId={selectedBookingId}
                        onBack={handleBackFromDetails}
                      />
                    </div>
                  </div>
                ) : (
                  <div key="list" className="w-full flex flex-col">
                    {/* Filters and Search */}
                    <div className="px-6 pt-6 pb-4 border-b border-border space-y-4">
                      {/* Search Bar */}
                      <div className="relative">
                        <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
                        <input
                          type="text"
                          placeholder="Search by property name or host..."
                          value={searchTerm}
                          onChange={(e) => setSearchTerm(e.target.value)}
                          className="w-full pl-10 pr-4 py-2 bg-card border border-border rounded-lg text-foreground placeholder-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent"
                        />
                      </div>

                      {/* Filter Tabs */}
                      <div className="flex flex-wrap gap-2">
                        {filterOptions.map((option) => (
                          <button
                            key={option.value}
                            onClick={() => {
                              setFilterType(option.value);
                              setSearchTerm('');
                            }}
                            className={`px-4 py-2 rounded-lg font-medium text-sm transition-colors ${
                              filterType === option.value
                                ? 'bg-accent text-accent-foreground'
                                : 'bg-card border border-border text-foreground hover:bg-muted'
                            }`}
                          >
                            {option.label}
                          </button>
                        ))}
                      </div>
                    </div>

                    {/* Bookings List */}
                    <div className="flex-1 overflow-y-auto px-6 py-6 scrollbar-thin">
                      <AnimatePresence mode="wait">
                        {loading && (
                          <motion.div
                            key="loading"
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            className="flex items-center justify-center h-40"
                          >
                            <Loader className="w-8 h-8 text-accent animate-spin" />
                          </motion.div>
                        )}

                        {error && (
                          <motion.div
                            key="error"
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            className="p-4 bg-destructive/10 border border-destructive rounded-lg text-destructive"
                          >
                            {error}
                          </motion.div>
                        )}

                        {!loading && !error && filteredBookings.length === 0 && (
                          <motion.div
                            key="empty"
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            className="text-center py-12"
                          >
                            <p className="text-muted-foreground text-lg">
                              {searchTerm
                                ? 'No bookings match your search'
                                : 'No bookings yet. Start planning your next adventure!'}
                            </p>
                          </motion.div>
                        )}

                        {!loading && !error && filteredBookings.length > 0 && (
                          <motion.div
                            key="list"
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            className="grid grid-cols-1 md:grid-cols-2 gap-4"
                          >
                            {filteredBookings.map((booking) => (
                              <BookingCard
                                key={booking.id}
                                booking={booking}
                                onViewDetails={handleViewDetails}
                              />
                            ))}
                          </motion.div>
                        )}
                      </AnimatePresence>
                    </div>
                  </div>
                )}
              </AnimatePresence>
            </div>
          </motion.div>
        </div>
      )}
    </AnimatePresence>
  );
}
