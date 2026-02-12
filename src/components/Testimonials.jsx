import { motion } from "framer-motion";

const testimonials = [
  {
    id: 1,
    quote:
      "The quiet confidence of every detail. From arrival to departure, we felt genuinely cared for.",
    author: "Eleanor & James",
    location: "Sydney, Australia",
  },
  {
    id: 2,
    quote:
      "Not a hotel. Not a rental. Something far more refined — a place that understands what luxury truly means.",
    author: "Marcus Chen",
    location: "Singapore",
  },
  {
    id: 3,
    quote:
      "We return every year. The lodges change, but the feeling never does — calm, intentional, and deeply restorative.",
    author: "Sarah & Tom",
    location: "London, UK",
  },
];

export default function Testimonials() {
  return (
    <section id="testimonials" className="py-32 px-6 lg:px-12">
      <div className="max-w-[1200px] mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6, ease: "easeOut" }}
          className="text-center mb-20"
        >
          <h2
            className="text-4xl md:text-5xl mb-6"
            style={{ fontFamily: "var(--font-serif)" }}
          >
            Trusted by Travelers
          </h2>
          <p className="text-lg opacity-80 max-w-2xl mx-auto leading-relaxed">
            Words from those who have discovered New Zealand with us.
          </p>
        </motion.div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
          {testimonials.map((testimonial, index) => (
            <motion.div
              key={testimonial.id}
              initial={{ opacity: 0, y: 30 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true }}
              transition={{
                duration: 0.5,
                delay: index * 0.1,
                ease: "easeOut",
              }}
              className="bg-[var(--warm-sand)] dark:bg-[var(--deep-forest)] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)] rounded-[1.75rem] p-10 space-y-6"
            >
              <p
                className="text-lg leading-relaxed opacity-90"
                style={{ fontFamily: "var(--font-serif)" }}
              >
                "{testimonial.quote}"
              </p>
              <div className="pt-4 border-t border-[var(--soft-stone)] dark:border-[#3a3f3b]">
                <p className="font-medium">{testimonial.author}</p>
                <p className="text-sm opacity-70 mt-1">
                  {testimonial.location}
                </p>
              </div>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  );
}
