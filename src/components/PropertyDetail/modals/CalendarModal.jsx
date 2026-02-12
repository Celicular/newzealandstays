import { motion, AnimatePresence } from "motion/react";
import { X, ChevronLeft, ChevronRight } from "lucide-react";
import { useState } from "react";

export function CalendarModal({
  isOpen,
  onClose,
  onSelectDates,
  selectedDates,
  bookedDates,
}) {
  const [currentMonth, setCurrentMonth] = useState(new Date());
  const [tempStartDate, setTempStartDate] = useState(
    selectedDates.start ? new Date(selectedDates.start) : null,
  );
  const [tempEndDate, setTempEndDate] = useState(
    selectedDates.end ? new Date(selectedDates.end) : null,
  );
  const [isSelectingEnd, setIsSelectingEnd] = useState(false);

  const getDaysInMonth = (date) => {
    return new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate();
  };

  const getFirstDayOfMonth = (date) => {
    return new Date(date.getFullYear(), date.getMonth(), 1).getDay();
  };

  const isDateBooked = (date) => {
    if (!bookedDates || bookedDates.length === 0) return false;
    const dateStr = date.toISOString().split("T")[0];
    return bookedDates.some((booked) => {
      if (typeof booked === "string") return booked === dateStr;
      return booked.date === dateStr;
    });
  };

  const isDateInRange = (date) => {
    if (!tempStartDate || !tempEndDate) return false;
    return date > tempStartDate && date < tempEndDate;
  };

  const isStartOrEndDate = (date) => {
    if (!tempStartDate) return false;
    const dateStr = date.toISOString().split("T")[0];
    const startStr = tempStartDate.toISOString().split("T")[0];
    const endStr = tempEndDate ? tempEndDate.toISOString().split("T")[0] : null;
    return dateStr === startStr || dateStr === endStr;
  };

  const handleDateClick = (day) => {
    const clickedDate = new Date(
      currentMonth.getFullYear(),
      currentMonth.getMonth(),
      day,
    );

    if (isDateBooked(clickedDate)) return;

    if (!tempStartDate) {
      setTempStartDate(clickedDate);
      setIsSelectingEnd(true);
    } else if (!tempEndDate) {
      if (clickedDate < tempStartDate) {
        setTempEndDate(tempStartDate);
        setTempStartDate(clickedDate);
        setIsSelectingEnd(false);
      } else {
        setTempEndDate(clickedDate);
        setIsSelectingEnd(false);
      }
    } else {
      setTempStartDate(clickedDate);
      setTempEndDate(null);
      setIsSelectingEnd(true);
    }
  };

  const handleConfirm = () => {
    if (tempStartDate && tempEndDate) {
      onSelectDates({
        start: tempStartDate,
        end: tempEndDate,
      });
    }
  };

  const previousMonth = () => {
    setCurrentMonth(
      new Date(currentMonth.getFullYear(), currentMonth.getMonth() - 1),
    );
  };

  const nextMonth = () => {
    setCurrentMonth(
      new Date(currentMonth.getFullYear(), currentMonth.getMonth() + 1),
    );
  };

  const monthName = currentMonth.toLocaleDateString("en-US", {
    month: "long",
    year: "numeric",
  });
  const daysInMonth = getDaysInMonth(currentMonth);
  const firstDay = getFirstDayOfMonth(currentMonth);
  const days = Array(firstDay)
    .fill(null)
    .concat(Array.from({ length: daysInMonth }, (_, i) => i + 1));

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={onClose}
          className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4"
        >
          <motion.div
            initial={{ scale: 0.9, opacity: 0 }}
            animate={{ scale: 1, opacity: 1 }}
            exit={{ scale: 0.9, opacity: 0 }}
            onClick={(e) => e.stopPropagation()}
            className="bg-card dark:bg-card rounded-3xl shadow-2xl max-w-2xl w-full p-8 relative"
          >
            {/* Close Button */}
            <button
              onClick={onClose}
              className="absolute top-4 right-4 p-2 hover:bg-secondary rounded-lg transition-colors cursor-pointer"
            >
              <X className="w-6 h-6 text-foreground" />
            </button>

            <h2 className="text-2xl font-serif text-foreground mb-6">
              Select Dates
            </h2>

            {/* Date Inputs */}
            <div className="grid grid-cols-2 gap-4 mb-6">
              <div>
                <label className="block text-sm text-muted-foreground mb-2">
                  Check-in
                </label>
                <input
                  type="text"
                  value={
                    tempStartDate
                      ? tempStartDate.toLocaleDateString("en-US", {
                          month: "short",
                          day: "numeric",
                          year: "numeric",
                        })
                      : ""
                  }
                  readOnly
                  className="w-full px-4 py-2 bg-secondary/50 rounded-lg text-foreground border border-border"
                />
              </div>
              <div>
                <label className="block text-sm text-muted-foreground mb-2">
                  Check-out
                </label>
                <input
                  type="text"
                  value={
                    tempEndDate
                      ? tempEndDate.toLocaleDateString("en-US", {
                          month: "short",
                          day: "numeric",
                          year: "numeric",
                        })
                      : ""
                  }
                  readOnly
                  className="w-full px-4 py-2 bg-secondary/50 rounded-lg text-foreground border border-border"
                />
              </div>
            </div>

            {/* Calendar */}
            <div className="bg-secondary/30 dark:bg-secondary/20 rounded-2xl p-6 mb-6">
              {/* Month Header */}
              <div className="flex items-center justify-between mb-6">
                <button
                  onClick={previousMonth}
                  className="p-2 hover:bg-background rounded-lg transition-colors cursor-pointer"
                >
                  <ChevronLeft className="w-5 h-5 text-foreground" />
                </button>
                <h3 className="text-lg font-serif font-bold text-foreground min-w-48 text-center">
                  {monthName}
                </h3>
                <button
                  onClick={nextMonth}
                  className="p-2 hover:bg-background rounded-lg transition-colors cursor-pointer"
                >
                  <ChevronRight className="w-5 h-5 text-foreground" />
                </button>
              </div>

              {/* Weekday Headers */}
              <div className="grid grid-cols-7 gap-2 mb-4">
                {["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"].map(
                  (day) => (
                    <div
                      key={day}
                      className="text-center text-sm font-medium text-muted-foreground py-2"
                    >
                      {day}
                    </div>
                  ),
                )}
              </div>

              {/* Days */}
              <div className="grid grid-cols-7 gap-2">
                {days.map((day, idx) => {
                  if (!day) {
                    return <div key={`empty-${idx}`} />;
                  }

                  const date = new Date(
                    currentMonth.getFullYear(),
                    currentMonth.getMonth(),
                    day,
                  );
                  // Check if date is today or in the future (ignore time)
                  const today = new Date();
                  today.setHours(0, 0, 0, 0);
                  date.setHours(0, 0, 0, 0);
                  const isPastDate = date < today;
                  const isBooked = isDateBooked(date);
                  const inRange = isDateInRange(date);
                  const isStartEnd = isStartOrEndDate(date);

                  return (
                    <motion.button
                      key={day}
                      whileHover={
                        !isBooked && !isPastDate ? { scale: 1.05 } : {}
                      }
                      onClick={() => !isPastDate && handleDateClick(day)}
                      disabled={isBooked || isPastDate}
                      className={`py-3 rounded-lg text-sm font-medium transition-colors ${
                        isStartEnd
                          ? "bg-accent text-accent-foreground"
                          : inRange
                            ? "bg-accent/30 text-foreground"
                            : isBooked || isPastDate
                              ? "bg-destructive/20 text-destructive/50 cursor-not-allowed"
                              : "hover:bg-secondary text-foreground"
                      }`}
                    >
                      {day}
                    </motion.button>
                  );
                })}
              </div>
            </div>

            {/* Actions */}
            <div className="flex gap-3">
              <button
                onClick={onClose}
                className="flex-1 px-6 py-3 bg-secondary hover:bg-secondary/80 text-foreground rounded-lg font-medium transition-colors cursor-pointer"
              >
                Cancel
              </button>
              <button
                onClick={handleConfirm}
                disabled={!tempStartDate || !tempEndDate}
                className="flex-1 px-6 py-3 bg-accent hover:bg-accent/90 disabled:opacity-50 disabled:cursor-not-allowed text-accent-foreground rounded-lg font-medium transition-colors cursor-pointer"
              >
                Confirm
              </button>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
