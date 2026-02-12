import React from 'react';
import { motion } from 'motion/react';
import { Calendar, Users, MapPin, DollarSign, Clock } from 'lucide-react';

export default function BookingCard({ booking, onViewDetails }) {
  const calculateNights = (checkIn, checkOut) => {
    const check_in = new Date(checkIn);
    const check_out = new Date(checkOut);
    return Math.ceil((check_out - check_in) / (1000 * 60 * 60 * 24));
  };

  const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-NZ', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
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

  const nights = calculateNights(booking.check_in_date, booking.check_out_date);

  return (
    <motion.div
      initial={{ opacity: 0, y: 20 }}
      animate={{ opacity: 1, y: 0 }}
      exit={{ opacity: 0, y: -20 }}
      transition={{ duration: 0.3 }}
    >
      <div className="bg-card border border-border rounded-lg overflow-hidden hover:shadow-lg transition-shadow hover:border-accent">
        <div className="p-5 sm:p-6">
          {/* Header with Property Name and Status */}
          <div className="flex items-start justify-between gap-3 mb-4">
            <div className="flex-1 min-w-0">
              <h3 className="text-lg font-serif text-foreground truncate">
                {booking.property_name}
              </h3>
              <p className="text-sm text-muted-foreground mt-1">
                Booking ID: #{booking.id}
              </p>
            </div>
            <span
              className={`px-3 py-1 rounded-full text-xs font-medium whitespace-nowrap ${getStatusColor(
                booking.status
              )}`}
            >
              {booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}
            </span>
          </div>

          {/* Booking Details Grid */}
          <div className="space-y-3 mb-5">
            {/* Dates */}
            <div className="flex items-center gap-3 text-sm">
              <Calendar className="w-4 h-4 text-accent flex-shrink-0" />
              <div className="min-w-0">
                <span className="text-muted-foreground">
                  {formatDate(booking.check_in_date)} - {formatDate(booking.check_out_date)}
                </span>
              </div>
            </div>

            {/* Duration */}
            <div className="flex items-center gap-3 text-sm">
              <Clock className="w-4 h-4 text-accent flex-shrink-0" />
              <span className="text-muted-foreground">{nights} nights</span>
            </div>

            {/* Guests */}
            <div className="flex items-center gap-3 text-sm">
              <Users className="w-4 h-4 text-accent flex-shrink-0" />
              <span className="text-muted-foreground">{booking.total_guests} guest(s)</span>
            </div>

            {/* Host */}
            <div className="flex items-center gap-3 text-sm">
              <MapPin className="w-4 h-4 text-accent flex-shrink-0" />
              <span className="text-muted-foreground">Host: {booking.host_name}</span>
            </div>

            {/* Price */}
            <div className="flex items-center gap-3 text-sm pt-2 border-t border-border">
              <DollarSign className="w-4 h-4 text-accent flex-shrink-0" />
              <span className="font-medium text-foreground">
                ${parseFloat(booking.total_price).toFixed(2)}
              </span>
            </div>
          </div>

          {/* View Details Button */}
          <button
            onClick={() => onViewDetails(booking.id)}
            className="w-full px-4 py-2.5 bg-accent text-accent-foreground font-medium rounded-md hover:bg-opacity-90 transition-colors text-sm"
          >
            View Details
          </button>
        </div>
      </div>
    </motion.div>
  );
}
