import { useState } from "react";
import { motion } from "motion/react";
import { ChevronLeft, ChevronRight } from "lucide-react";

export function PropertyDates({
  bookedDates = [],
  selectedDates,
  onOpenCalendar,
  maxGuests,
}) {
  const [currentMonth, setCurrentMonth] = useState(new Date());
  const [nextMonth, setNextMonth] = useState(
    new Date(currentMonth.getFullYear(), currentMonth.getMonth() + 1),
  );

  const formatDate = (date) => {
    if (!date) return "Select date";
    // Convert string to Date if needed
    const dateObj = typeof date === "string" ? new Date(date) : date;
    return dateObj.toLocaleDateString("en-US", {
      month: "short",
      day: "numeric",
      year: "numeric",
    });
  };

  const handlePrevMonth = () => {
    const newCurrentMonth = new Date(
      currentMonth.getFullYear(),
      currentMonth.getMonth() - 1,
    );
    setCurrentMonth(newCurrentMonth);
    setNextMonth(
      new Date(newCurrentMonth.getFullYear(), newCurrentMonth.getMonth() + 1),
    );
  };

  const handleNextMonth = () => {
    const newCurrentMonth = new Date(
      currentMonth.getFullYear(),
      currentMonth.getMonth() + 1,
    );
    setCurrentMonth(newCurrentMonth);
    setNextMonth(
      new Date(newCurrentMonth.getFullYear(), newCurrentMonth.getMonth() + 1),
    );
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

  const isDatePassed = (date) => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return date < today;
  };

  const isDateBooked = (date) => {
    if (!date) return false;
    return bookedDates?.some(
      (booked) => new Date(booked).toDateString() === date.toDateString(),
    );
  };

  const isDateInRange = (date) => {
    if (!selectedDates?.start || !selectedDates?.end) return false;
    const start =
      selectedDates.start instanceof Date
        ? selectedDates.start
        : new Date(selectedDates.start);
    const end =
      selectedDates.end instanceof Date
        ? selectedDates.end
        : new Date(selectedDates.end);
    return date >= start && date <= end;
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

  const renderMonthCalendar = (month, title) => {
    const days = renderCalendar(month);

    return (
      <div>
        <h3 className="text-lg font-serif text-foreground mb-4 text-center">
          {title} {month.getFullYear()}
        </h3>

        <div className="grid grid-cols-7 gap-2 mb-4">
          {dayNames.map((day) => (
            <div
              key={day}
              className="text-center text-xs font-medium text-muted-foreground"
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

            const booked = isDateBooked(date);
            const passed = isDatePassed(date);
            const inRange = isDateInRange(date);
            const startDate =
              selectedDates?.start instanceof Date
                ? selectedDates.start
                : selectedDates?.start
                  ? new Date(selectedDates.start)
                  : null;
            const endDate =
              selectedDates?.end instanceof Date
                ? selectedDates.end
                : selectedDates?.end
                  ? new Date(selectedDates.end)
                  : null;
            const isStart =
              startDate && date.toDateString() === startDate.toDateString();
            const isEnd =
              endDate && date.toDateString() === endDate.toDateString();

            return (
              <motion.button
                key={date.toDateString()}
                onClick={() => onOpenCalendar(date)}
                disabled={booked || passed}
                className={`
                  w-full py-2 text-sm rounded-lg font-medium transition-all
                  ${
                    booked || passed
                      ? "bg-destructive/20 text-destructive cursor-not-allowed opacity-50"
                      : isStart || isEnd
                        ? "bg-accent text-accent-foreground shadow-md"
                        : inRange
                          ? "bg-accent/20 text-foreground"
                          : "bg-secondary text-secondary-foreground border border-border hover:border-accent/50 shadow-sm"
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
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border bg-gradient-to-br from-accent/5 to-transparent rounded-xl px-6 md:px-8"
      id="dates"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Select Your Dates
      </h2>

      {/* Calendar Display */}
      <div className="mb-8 p-6 bg-card rounded-2xl border border-border shadow-sm">
        {/* Month Navigation */}
        <div className="flex items-center justify-between mb-6">
          <button
            onClick={handlePrevMonth}
            className="p-2 hover:bg-secondary rounded-lg transition-colors cursor-pointer"
          >
            <ChevronLeft className="w-5 h-5 text-accent" />
          </button>
          <h3 className="font-serif text-lg text-foreground flex-1 text-center">
            {monthNames[currentMonth.getMonth()]} {currentMonth.getFullYear()} -{" "}
            {monthNames[nextMonth.getMonth()]} {nextMonth.getFullYear()}
          </h3>
          <button
            onClick={handleNextMonth}
            className="p-2 hover:bg-secondary rounded-lg transition-colors cursor-pointer"
          >
            <ChevronRight className="w-5 h-5 text-accent" />
          </button>
        </div>

        {/* Two Calendars */}
        <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
          {renderMonthCalendar(
            currentMonth,
            monthNames[currentMonth.getMonth()],
          )}
          {renderMonthCalendar(nextMonth, monthNames[nextMonth.getMonth()])}
        </div>
      </div>

      {/* Selected Dates Display */}
      {selectedDates?.start && selectedDates?.end && (
        <div className="p-6 bg-gradient-to-br from-accent/10 to-accent/5 rounded-xl border border-accent/20 mb-6">
          <p className="text-sm text-muted-foreground mb-2">Your stay</p>
          <p className="text-lg font-serif text-foreground">
            {selectedDates.start.toLocaleDateString()} to{" "}
            {selectedDates.end.toLocaleDateString()}
          </p>
          <p className="text-sm text-muted-foreground mt-2">
            {Math.ceil(
              (selectedDates.end - selectedDates.start) / (1000 * 60 * 60 * 24),
            )}{" "}
            nights
          </p>
        </div>
      )}

      {/* Availability Legend */}
      <div className="p-6 bg-gradient-to-r from-accent/10 to-accent/5 rounded-xl flex flex-wrap items-center gap-6 border border-accent/20">
        <div className="flex items-center gap-2">
          <div className="w-4 h-4 bg-accent rounded shadow-md"></div>
          <span className="text-sm text-foreground/80">Selected</span>
        </div>
        <div className="flex items-center gap-2">
          <div className="w-4 h-4 bg-accent/30 rounded shadow-md"></div>
          <span className="text-sm text-foreground/80">In Range</span>
        </div>
        <div className="flex items-center gap-2">
          <div className="w-4 h-4 bg-destructive/30 rounded shadow-md"></div>
          <span className="text-sm text-foreground/80">Booked</span>
        </div>
      </div>
    </motion.section>
  );
}
