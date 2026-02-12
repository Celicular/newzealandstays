import { useState, useEffect } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { ChevronLeft, ChevronRight, X, Calendar } from "lucide-react";

export default function CalendarModal({ isOpen, onClose, onDateSelect }) {
  const [currentMonth, setCurrentMonth] = useState(new Date());
  const [nextMonth, setNextMonth] = useState(
    new Date(currentMonth.getFullYear(), currentMonth.getMonth() + 1),
  );
  const [selectedDates, setSelectedDates] = useState({
    start: null,
    end: null,
  });

  // Load from localStorage on mount
  useEffect(() => {
    if (isOpen) {
      const stored = localStorage.getItem("selectedDates");
      if (stored) {
        try {
          const dates = JSON.parse(stored);
          setSelectedDates({
            start: dates.start ? new Date(dates.start) : null,
            end: dates.end ? new Date(dates.end) : null,
          });
        } catch (error) {
          console.error("Error loading dates:", error);
        }
      }
    }
  }, [isOpen]);

  const isDateInPast = (date) => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return date < today;
  };

  const isDateInRange = (date) => {
    if (!selectedDates?.start || !selectedDates?.end) return false;
    return date >= selectedDates.start && date <= selectedDates.end;
  };

  const renderCalendar = (month) => {
    const year = month.getFullYear();
    const monthIndex = month.getMonth();
    const firstDay = new Date(year, monthIndex, 1);
    const lastDay = new Date(year, monthIndex + 1, 0);
    const daysInMonth = lastDay.getDate();
    const startingDayOfWeek = firstDay.getDay();

    const days = [];
    for (let i = 0; i < startingDayOfWeek; i++) {
      days.push(null);
    }
    for (let i = 1; i <= daysInMonth; i++) {
      days.push(new Date(year, monthIndex, i));
    }

    return days;
  };

  const handleDateClick = (date) => {
    if (!date || isDateInPast(date)) return;

    if (!selectedDates.start || (selectedDates.start && selectedDates.end)) {
      // Start a new selection
      setSelectedDates({ start: date, end: null });
    } else if (date < selectedDates.start) {
      // If clicked date is before start, make it the start
      setSelectedDates({ start: date, end: selectedDates.start });
    } else {
      // Set as end date
      const newDates = { start: selectedDates.start, end: date };
      setSelectedDates(newDates);

      // Save to localStorage
      localStorage.setItem(
        "selectedDates",
        JSON.stringify({
          start: newDates.start.toISOString().split("T")[0],
          end: newDates.end.toISOString().split("T")[0],
        }),
      );

      // Trigger callback
      if (onDateSelect) {
        onDateSelect(newDates);
      }
    }
  };

  const monthNames = [
    "January",
    "February",
    "March",
    "April",
    "May",
    "June",
    "July",
    "August",
    "September",
    "October",
    "November",
    "December",
  ];

  const dayNames = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

  const renderMonthCalendar = (month) => {
    const days = renderCalendar(month);

    return (
      <div>
        <h3
          className="text-lg font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] mb-4 text-center"
          style={{ fontFamily: "var(--font-serif)" }}
        >
          {monthNames[month.getMonth()]} {month.getFullYear()}
        </h3>

        <div className="grid grid-cols-7 gap-2 mb-4">
          {dayNames.map((day) => (
            <div
              key={day}
              className="text-center text-xs font-medium text-[var(--deep-forest)]/60 dark:text-[var(--alpine-mist)]/60"
            >
              {day}
            </div>
          ))}
        </div>

        <div className="grid grid-cols-7 gap-2">
          {days.map((date, idx) => {
            if (!date) {
              return <div key={`empty-${idx}`} />;
            }

            const inRange = isDateInRange(date);
            const isStart =
              selectedDates?.start &&
              date.toDateString() === selectedDates.start?.toDateString();
            const isEnd =
              selectedDates?.end &&
              date.toDateString() === selectedDates.end?.toDateString();
            const isPast = isDateInPast(date);

            return (
              <motion.button
                key={date.toDateString()}
                onClick={() => handleDateClick(date)}
                disabled={isPast}
                className={`cursor-pointer
                  w-full py-2 text-sm rounded-lg font-medium transition-all
                  ${
                    isPast
                      ? "bg-[var(--soft-stone)]/30 dark:bg-[var(--charcoal-moss)]/30 text-[var(--deep-forest)]/40 dark:text-[var(--alpine-mist)]/40 cursor-not-allowed"
                      : isStart || isEnd
                        ? "bg-[var(--muted-gold)] text-[var(--deep-forest)] font-semibold shadow-md"
                        : inRange
                          ? "bg-[var(--muted-gold)]/20 dark:bg-[var(--muted-gold)]/10 text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
                          : "bg-white dark:bg-[#262a26] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] border border-[var(--soft-stone)] dark:border-[#3a3f3b] hover:border-[var(--muted-gold)] dark:hover:border-[var(--muted-gold)] hover:bg-[var(--warm-sand)]/30 dark:hover:bg-[#2f3429]"
                  }
                `}
              >
                {date.getDate()}
              </motion.button>
            );
          })}
        </div>
      </div>
    );
  };

  return (
    <AnimatePresence>
      {isOpen && (
        <>
          {/* Backdrop */}
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={onClose}
            className="fixed inset-0 z-40 bg-black/40 dark:bg-black/60 backdrop-blur-sm"
          />

          {/* Modal */}
          <motion.div
            initial={{ opacity: 0, scale: 0.95, y: 20 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 20 }}
            transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
            className="fixed inset-0 z-50 flex items-start justify-center pt-20 md:pt-32 px-4 pointer-events-none"
          >
            <div className="w-full max-w-3xl pointer-events-auto">
              {/* Modal Container */}
              <div className="bg-white dark:bg-[#1f2f2b] rounded-2xl shadow-2xl overflow-hidden border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)]">
                {/* Header */}
                <div className="flex items-center justify-between p-6 md:p-8 border-b border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] bg-gradient-to-r from-[var(--alpine-mist)] to-white dark:from-[var(--charcoal-moss)] dark:to-[var(--deep-forest)]">
                  <div className="flex items-center gap-3">
                    <div className="p-2 bg-[var(--muted-gold)]/20 dark:bg-[var(--muted-gold)]/10 rounded-full">
                      <Calendar className="w-5 h-5 text-[var(--muted-gold)]" />
                    </div>
                    <div>
                      <h2
                        className="text-xl md:text-2xl font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
                        style={{ fontFamily: "var(--font-serif)" }}
                      >
                        Select Dates
                      </h2>
                      <p className="text-xs md:text-sm text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] opacity-70 mt-1">
                        Choose your check-in and check-out dates
                      </p>
                    </div>
                  </div>
                  <button
                    onClick={onClose}
                    className="p-2 hover:bg-[var(--deep-forest)]/10 dark:hover:bg-[var(--alpine-mist)]/10 rounded-lg transition-colors cursor-pointer"
                    aria-label="Close modal"
                  >
                    <X className="w-5 h-5 text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]" />
                  </button>
                </div>

                {/* Calendar Content */}
                <div className="p-6 md:p-8">
                  {/* Month Navigation */}
                  <div className="flex items-center justify-between mb-8">
                    <button
                      onClick={() => {
                        setCurrentMonth(
                          new Date(
                            currentMonth.getFullYear(),
                            currentMonth.getMonth() - 1,
                          ),
                        );
                        setNextMonth(
                          new Date(
                            currentMonth.getFullYear(),
                            currentMonth.getMonth(),
                          ),
                        );
                      }}
                      className="p-2 hover:bg-[var(--warm-sand)]/50 dark:hover:bg-[#262a26] rounded-lg transition-colors cursor-pointer"
                    >
                      <ChevronLeft className="w-5 h-5 text-[var(--muted-gold)]" />
                    </button>
                    <h3
                      className="font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] flex-1 text-center"
                      style={{ fontFamily: "var(--font-serif)" }}
                    >
                      {monthNames[currentMonth.getMonth()]}{" "}
                      {currentMonth.getFullYear()} -{" "}
                      {monthNames[nextMonth.getMonth()]}{" "}
                      {nextMonth.getFullYear()}
                    </h3>
                    <button
                      onClick={() => {
                        setCurrentMonth(
                          new Date(
                            currentMonth.getFullYear(),
                            currentMonth.getMonth() + 1,
                          ),
                        );
                        setNextMonth(
                          new Date(
                            currentMonth.getFullYear(),
                            currentMonth.getMonth() + 2,
                          ),
                        );
                      }}
                      className="p-2 hover:bg-[var(--warm-sand)]/50 dark:hover:bg-[#262a26] rounded-lg transition-colors cursor-pointer"
                    >
                      <ChevronRight className="w-5 h-5 text-[var(--muted-gold)]" />
                    </button>
                  </div>

                  {/* Two Month Calendar Grid */}
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                    {renderMonthCalendar(currentMonth)}
                    {renderMonthCalendar(nextMonth)}
                  </div>

                  {/* Date Range Display */}
                  {selectedDates?.start && selectedDates?.end && (
                    <div className="p-4 bg-[var(--warm-sand)]/30 dark:bg-[var(--charcoal-moss)]/50 rounded-lg border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] text-center">
                      <p className="text-xs text-[var(--deep-forest)]/60 dark:text-[var(--alpine-mist)]/60 mb-2">
                        Your stay
                      </p>
                      <p className="text-lg font-bold text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]">
                        {selectedDates.start.toLocaleDateString("en-US", {
                          month: "short",
                          day: "numeric",
                        })}{" "}
                        -{" "}
                        {selectedDates.end.toLocaleDateString("en-US", {
                          month: "short",
                          day: "numeric",
                        })}
                      </p>
                      <p className="text-sm text-[var(--deep-forest)]/70 dark:text-[var(--alpine-mist)]/70 mt-2">
                        {Math.ceil(
                          (selectedDates.end - selectedDates.start) /
                            (1000 * 60 * 60 * 24),
                        )}{" "}
                        nights
                      </p>
                    </div>
                  )}
                </div>

                {/* Footer */}
                <div className="p-4 md:p-6 bg-[var(--warm-sand)]/20 dark:bg-[var(--charcoal-moss)]/50 border-t border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] flex gap-3 justify-end">
                  <motion.button
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.98 }}
                    onClick={onClose}
                    className="px-6 py-2.5 rounded-lg border border-[var(--soft-stone)] dark:border-[var(--charcoal-moss)] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] hover:bg-white/50 dark:hover:bg-[var(--deep-forest)]/30 transition-colors cursor-pointer font-medium"
                  >
                    Cancel
                  </motion.button>
                  <motion.button
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.98 }}
                    onClick={onClose}
                    disabled={!selectedDates.start || !selectedDates.end}
                    className="px-6 py-2.5 rounded-lg bg-[var(--muted-gold)] text-[var(--deep-forest)] font-semibold hover:shadow-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                  >
                    Done
                  </motion.button>
                </div>
              </div>
            </div>
          </motion.div>
        </>
      )}
    </AnimatePresence>
  );
}
