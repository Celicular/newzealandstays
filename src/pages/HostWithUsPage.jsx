import { motion } from "framer-motion";
import { useNavigate } from "react-router-dom";
import {
  ArrowRight,
  Home,
  Globe,
  Users,
  BarChart3,
  Shield,
  Clock,
} from "lucide-react";
import Navbar from "../components/Navbar";
import Footer from "../components/Footer";

export default function HostWithUsPage() {
  const navigate = useNavigate();

  const features = [
    {
      icon: Home,
      title: "Centralized Hosting",
      description: "Manage all your properties from one unified dashboard",
    },
    {
      icon: Globe,
      title: "Expanded Reach",
      description:
        "Access a global network of guests seeking quality accommodations",
    },
    {
      icon: Users,
      title: "Dedicated Support",
      description:
        "Round-the-clock support team to assist with guest relations",
    },
    {
      icon: BarChart3,
      title: "Smart Pricing",
      description: "Dynamic pricing tools to optimize your rental income",
    },
    {
      icon: Shield,
      title: "Secure Transactions",
      description: "Protected payments and verified guest screening",
    },
    {
      icon: Clock,
      title: "Easy Management",
      description: "Streamlined booking and scheduling tools",
    },
  ];

  return (
    <div className="w-full min-h-screen bg-[var(--background)] text-[var(--deep-forest)]">
      <Navbar isTransparent={false} />

      {/* Hero Section */}
      <section className="pt-32 pb-20 px-6 lg:px-12 bg-gradient-to-b from-[var(--warm-sand)] to-[var(--background)]">
        <div className="max-w-[1400px] mx-auto">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6, ease: "easeOut" }}
            className="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center"
          >
            {/* Left Content */}
            <div className="space-y-8">
              <div className="space-y-4">
                <h1
                  className="text-5xl lg:text-6xl font-light leading-tight"
                  style={{ fontFamily: "var(--font-serif)" }}
                >
                  You Can Host With Us
                </h1>
                <p className="text-lg text-gray-600 leading-relaxed font-light">
                  Join New Zealand Stays and turn your property into a thriving
                  short-term rental business. Our platform is powered by
                  BookHolidayRental.com, connecting property hosts with
                  discerning travelers worldwide.
                </p>
              </div>

              <div className="space-y-4">
                <p className="text-base text-gray-700 font-light">
                  Hosting is managed and powered by:
                </p>
                <img
                  src="/bhrlogo.png"
                  alt="BookHolidayRental.com"
                  className="h-12 object-contain"
                />
              </div>

              <motion.button
                whileHover={{ scale: 1.05 }}
                whileTap={{ scale: 0.95 }}
                onClick={() =>
                  window.open(
                    "https://bookholidayrental.com/#/hosting",
                    "_blank",
                  )
                }
                className="inline-flex items-center gap-3 px-8 py-4 bg-[var(--deep-forest)] text-white rounded-lg hover:bg-[var(--deep-forest)]/90 transition-all duration-300 font-medium tracking-wider"
              >
                Get Started Hosting
                <ArrowRight size={20} />
              </motion.button>
            </div>

            {/* Right Image */}
            <motion.div
              initial={{ opacity: 0, scale: 0.95 }}
              animate={{ opacity: 1, scale: 1 }}
              transition={{ duration: 0.6, delay: 0.2 }}
              className="relative"
            >
              <div className="aspect-square rounded-2xl overflow-hidden shadow-2xl">
                <img
                  src="https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxsdXh1cnklMjBob3RlbHxlbnwxfHx8fDE3NzA3MzkxOTZ8MA&ixlib=rb-4.1.0&q=80&w=600"
                  alt="Luxury Property"
                  className="w-full h-full object-cover"
                />
              </div>
              <div className="absolute inset-0 rounded-2xl bg-gradient-to-t from-[var(--deep-forest)]/20 to-transparent"></div>
            </motion.div>
          </motion.div>
        </div>
      </section>

      {/* Features Section */}
      <section className="py-32 px-6 lg:px-12">
        <div className="max-w-[1400px] mx-auto">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            transition={{ duration: 0.6 }}
            className="text-center mb-20"
          >
            <h2
              className="text-4xl lg:text-5xl font-light mb-6"
              style={{ fontFamily: "var(--font-serif)" }}
            >
              Why Host With Us
            </h2>
            <p className="text-lg text-gray-600 max-w-2xl mx-auto font-light">
              Our comprehensive hosting platform provides all the tools and
              support you need to succeed
            </p>
          </motion.div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            {features.map((feature, index) => {
              const Icon = feature.icon;
              return (
                <motion.div
                  key={index}
                  initial={{ opacity: 0, y: 30 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true }}
                  transition={{ duration: 0.5, delay: index * 0.1 }}
                  className="p-8 rounded-2xl bg-white border border-[var(--soft-stone)] hover:border-[var(--muted-gold)] hover:shadow-lg transition-all duration-300"
                >
                  <div className="mb-4 inline-flex p-3 rounded-lg bg-[var(--warm-sand)]">
                    <Icon size={24} className="text-[var(--deep-forest)]" />
                  </div>
                  <h3
                    className="text-xl font-medium mb-2 text-[var(--deep-forest)]"
                    style={{ fontFamily: "var(--font-serif)" }}
                  >
                    {feature.title}
                  </h3>
                  <p className="text-gray-600 font-light leading-relaxed">
                    {feature.description}
                  </p>
                </motion.div>
              );
            })}
          </div>
        </div>
      </section>

      {/* Benefits Section */}
      <section className="py-32 px-6 lg:px-12 bg-[var(--warm-sand)]">
        <div className="max-w-[1400px] mx-auto">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
            {/* Image */}
            <motion.div
              initial={{ opacity: 0, scale: 0.95 }}
              whileInView={{ opacity: 1, scale: 1 }}
              viewport={{ once: true }}
              transition={{ duration: 0.6 }}
              className="rounded-2xl overflow-hidden shadow-xl"
            >
              <img
                src="https://images.unsplash.com/photo-1552664730-d307ca884978?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxob3N0aW5nJTIwYnVzaW5lc3N8ZW58MXx8fHwxNzcwNzM5MTk2fDA&ixlib=rb-4.1.0&q=80&w=600"
                alt="Hosting Benefits"
                className="w-full h-full object-cover"
              />
            </motion.div>

            {/* Content */}
            <motion.div
              initial={{ opacity: 0, y: 20 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true }}
              transition={{ duration: 0.6 }}
              className="space-y-8"
            >
              <div>
                <h2
                  className="text-4xl font-light mb-6"
                  style={{ fontFamily: "var(--font-serif)" }}
                >
                  Maximize Your Property's Potential
                </h2>
                <p className="text-lg text-gray-700 font-light leading-relaxed">
                  Our platform connects quality properties with travelers
                  seeking authentic New Zealand experiences. With our managed
                  hosting ecosystem, you gain access to:
                </p>
              </div>

              <div className="space-y-4">
                {[
                  "Professional property management tools",
                  "Marketing to a global audience",
                  "Secure payment processing",
                  "Guest communication support",
                  "Performance analytics and insights",
                  "Legal compliance assistance",
                ].map((benefit, index) => (
                  <motion.div
                    key={index}
                    initial={{ opacity: 0, x: -20 }}
                    whileInView={{ opacity: 1, x: 0 }}
                    viewport={{ once: true }}
                    transition={{ duration: 0.5, delay: index * 0.1 }}
                    className="flex items-center gap-4"
                  >
                    <div className="w-2 h-2 rounded-full bg-[var(--muted-gold)]"></div>
                    <p className="text-gray-700 font-light">{benefit}</p>
                  </motion.div>
                ))}
              </div>
            </motion.div>
          </div>
        </div>
      </section>

      {/* CTA Section */}
      <section className="py-32 px-6 lg:px-12">
        <div className="max-w-[1200px] mx-auto">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            transition={{ duration: 0.6 }}
            className="text-center space-y-8"
          >
            <h2
              className="text-4xl lg:text-5xl font-light"
              style={{ fontFamily: "var(--font-serif)" }}
            >
              Ready to Start Hosting?
            </h2>
            <p className="text-lg text-gray-600 max-w-2xl mx-auto font-light">
              Join property hosts across New Zealand who are earning consistent
              income through our platform. Get started today and transform your
              property into a successful short-term rental business.
            </p>

            <motion.button
              whileHover={{ scale: 1.05 }}
              whileTap={{ scale: 0.95 }}
              onClick={() =>
                window.open("https://bookholidayrental.com/#/hosting", "_blank")
              }
              className="inline-flex items-center gap-3 px-10 py-5 bg-[var(--deep-forest)] text-white rounded-lg hover:bg-[var(--deep-forest)]/90 transition-all duration-300 font-medium text-lg tracking-wider"
            >
              Begin Your Hosting Journey
              <ArrowRight size={24} />
            </motion.button>
          </motion.div>
        </div>
      </section>

      <Footer />
    </div>
  );
}
