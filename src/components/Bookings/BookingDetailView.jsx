import React, { useState, useEffect } from 'react';
import { motion, AnimatePresence } from 'motion/react';
import { ArrowLeft, Calendar, Users, MapPin, DollarSign, Clock, Mail, Loader } from 'lucide-react';
import { getBookingDetail } from '../../api/axiosClient';

export default function BookingDetailView({ bookingId, onBack }) {
  const [booking, setBooking] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    const fetchBookingDetail = async () => {
      try {
        setLoading(true);
        setError(null);
        const response = await getBookingDetail(bookingId);
        console.log('Booking Detail Response:', response);
        
        // Handle both response.data.data and response.data (depending on axios config)
        const bookingData = response.data?.data || response.data;
        console.log('Booking Data:', bookingData);
        
        if (bookingData) {
          setBooking(bookingData);
        } else {
          setError('Failed to load booking details');
        }
      } catch (err) {
        setError('Error loading booking details');
        console.error('Booking detail error:', err);
      } finally {
        setLoading(false);
      }
    };

    fetchBookingDetail();
  }, [bookingId]);

  const calculateNights = (checkIn, checkOut) => {
    const check_in = new Date(checkIn);
    const check_out = new Date(checkOut);
    return Math.ceil((check_out - check_in) / (1000 * 60 * 60 * 24));
  };

  const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-NZ', {
      weekday: 'short',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    });
  };

  const formatTime = (timeString) => {
    const time = new Date(timeString);
    return time.toLocaleTimeString('en-NZ', {
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const getStatusColor = (status) => {
    switch (status) {
      case 'confirmed':
        return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200';
      case 'pending':
        return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200';
      case 'cancelled':
        return 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200';
      case 'completed':
        return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200';
      case 'rejected':
        return 'bg-destructive/10 text-destructive dark:bg-destructive/20';
      default:
        return 'bg-muted text-muted-foreground';
    }
  };

  return (
    <motion.div
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      exit={{ opacity: 0 }}
      transition={{ duration: 0.3 }}
      className="h-full flex flex-col"
    >
      {/* Header */}
      <div className="flex items-center gap-3 pb-4 border-b border-border">
        <button
          onClick={onBack}
          className="p-2 hover:bg-muted rounded-md transition-colors"
          title="Back to bookings"
        >
          <ArrowLeft className="w-5 h-5 text-foreground" />
        </button>
        <h2 className="text-2xl font-serif text-foreground flex-1">Booking Details</h2>
      </div>

      {/* Content */}
      <div className="flex-1 overflow-y-auto scrollbar-thin">
        <AnimatePresence mode="wait">
          {loading && (
            <motion.div
              key="loading"
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              className="flex items-center justify-center h-full py-8"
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
              className="mt-4 p-4 bg-destructive/10 border border-destructive rounded-lg text-destructive"
            >
              {error}
            </motion.div>
          )}

          {booking && (
            <motion.div
              key="content"
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -20 }}
              transition={{ duration: 0.3 }}
              className="py-6 space-y-6"
            >
              {/* Booking Status */}
              <div className="flex items-center justify-between">
                <h3 className="text-lg font-serif text-foreground">{booking.property_name}</h3>
                <span
                  className={`px-3 py-1 rounded-full text-sm font-medium ${getStatusColor(
                    booking.status
                  )}`}
                >
                  {booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}
                </span>
              </div>

              {/* Property Address */}
              {booking.property_address && (
                <div className="flex items-start gap-3 p-3 bg-muted rounded-lg">
                  <MapPin className="w-5 h-5 text-accent flex-shrink-0 mt-0.5" />
                  <p className="text-foreground">{booking.property_address}</p>
                </div>
              )}

              {/* Check-in / Check-out Section */}
              <div className="grid grid-cols-2 gap-3">
                <div className="p-4 bg-card border border-border rounded-lg">
                  <p className="text-xs text-muted-foreground font-medium uppercase tracking-wide mb-1">
                    Check-in
                  </p>
                  <p className="text-foreground font-medium">{formatDate(booking.check_in_date)}</p>
                </div>
                <div className="p-4 bg-card border border-border rounded-lg">
                  <p className="text-xs text-muted-foreground font-medium uppercase tracking-wide mb-1">
                    Check-out
                  </p>
                  <p className="text-foreground font-medium">{formatDate(booking.check_out_date)}</p>
                </div>
              </div>

              {/* Duration and Guests */}
              <div className="grid grid-cols-2 gap-3">
                <div className="flex items-center gap-2 p-3 bg-muted rounded-lg">
                  <Clock className="w-4 h-4 text-accent flex-shrink-0" />
                  <div>
                    <p className="text-xs text-muted-foreground">Duration</p>
                    <p className="font-medium text-foreground">
                      {calculateNights(booking.check_in_date, booking.check_out_date)} nights
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-2 p-3 bg-muted rounded-lg">
                  <Users className="w-4 h-4 text-accent flex-shrink-0" />
                  <div>
                    <p className="text-xs text-muted-foreground">Guests</p>
                    <p className="font-medium text-foreground">{booking.total_guests}</p>
                  </div>
                </div>
              </div>

              {/* Guest Breakdown */}
              {(booking.adults_count || booking.children_count || booking.infants_count || booking.pets_count) && (
                <div className="bg-card border border-border rounded-lg p-4">
                  <h4 className="font-medium text-foreground mb-3">Guest Breakdown</h4>
                  <div className="space-y-2 text-sm">
                    {booking.adults_count > 0 && (
                      <div className="flex justify-between text-muted-foreground">
                        <span>Adults</span>
                        <span className="font-medium text-foreground">{booking.adults_count}</span>
                      </div>
                    )}
                    {booking.children_count > 0 && (
                      <div className="flex justify-between text-muted-foreground">
                        <span>Children</span>
                        <span className="font-medium text-foreground">{booking.children_count}</span>
                      </div>
                    )}
                    {booking.infants_count > 0 && (
                      <div className="flex justify-between text-muted-foreground">
                        <span>Infants</span>
                        <span className="font-medium text-foreground">{booking.infants_count}</span>
                      </div>
                    )}
                    {booking.pets_count > 0 && (
                      <div className="flex justify-between text-muted-foreground">
                        <span>Pets</span>
                        <span className="font-medium text-foreground">{booking.pets_count}</span>
                      </div>
                    )}
                  </div>
                </div>
              )}

              {/* Special Requests */}
              {booking.special_requests && (
                <div className="bg-card border border-border rounded-lg p-4">
                  <h4 className="font-medium text-foreground mb-2">Special Requests</h4>
                  <p className="text-sm text-muted-foreground">{booking.special_requests}</p>
                </div>
              )}

              {/* Host Information */}
              <div className="bg-card border border-border rounded-lg p-4">
                <h4 className="font-medium text-foreground mb-3">Host Information</h4>
                <div className="space-y-2">
                  <p className="text-sm">
                    <span className="text-muted-foreground">Name: </span>
                    <span className="font-medium text-foreground">{booking.host_name}</span>
                  </p>
                  {booking.host_email && (
                    <div className="flex items-center gap-2 text-sm">
                      <Mail className="w-4 h-4 text-accent" />
                      <a href={`mailto:${booking.host_email}`} className="text-accent hover:underline">
                        {booking.host_email}
                      </a>
                    </div>
                  )}
                </div>
              </div>

              {/* Payment Information */}
              <div className="bg-card border border-border rounded-lg p-4">
                <h4 className="font-medium text-foreground mb-3">Payment Information</h4>
                <div className="space-y-3">
                  <div className="flex justify-between items-center pb-3 border-b border-border">
                    <span className="text-muted-foreground">Total Price</span>
                    <span className="text-lg font-serif text-accent">
                      ${parseFloat(booking.total_price).toFixed(2)}
                    </span>
                  </div>
                  {booking.payment_method && (
                    <div className="flex justify-between">
                      <span className="text-muted-foreground">Payment Method</span>
                      <span className="font-medium text-foreground capitalize">
                        {booking.payment_method.replace('_', ' ')}
                      </span>
                    </div>
                  )}
                  {booking.payment_status && (
                    <div className="flex justify-between">
                      <span className="text-muted-foreground">Payment Status</span>
                      <span className="font-medium text-foreground capitalize">
                        {booking.payment_status}
                      </span>
                    </div>
                  )}
                </div>
              </div>

              {/* Booking Notes */}
              {booking.notes && (
                <div className="bg-card border border-border rounded-lg p-4">
                  <h4 className="font-medium text-foreground mb-2">Notes</h4>
                  <p className="text-sm text-muted-foreground">{booking.notes}</p>
                </div>
              )}

              {/* Booking ID and Date */}
              <div className="text-xs text-muted-foreground space-y-1 p-3 bg-muted rounded-lg">
                <p>Booking ID: #{booking.id}</p>
                <p>Booked on: {formatDate(booking.created_at)}</p>
              </div>
            </motion.div>
          )}
        </AnimatePresence>
      </div>
    </motion.div>
  );
}
