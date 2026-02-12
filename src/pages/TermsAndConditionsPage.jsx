import { motion } from "framer-motion";
import Navbar from "../components/Navbar";
import Footer from "../components/Footer";

export default function TermsAndConditionsPage() {
  const sections = [
    {
      number: "1",
      title: "Agreement to Terms",
      content:
        "By accessing and using the New Zealand Stays website and services, you accept and agree to be bound by the terms and provision of this agreement. If you do not agree to abide by the above, please do not use this service.",
    },
    {
      number: "2",
      title: "Use License",
      content:
        "Permission is granted to temporarily download one copy of the materials (information or software) on New Zealand Stays for personal, non-commercial transitory viewing only. You may not modify, copy, use for commercial purposes, decompile, or reverse engineer any software without permission.",
    },
    {
      number: "3",
      title: "Disclaimer of Warranties",
      content:
        "The materials on New Zealand Stays are provided 'as is'. We make no warranties, expressed or implied, and hereby disclaim all other warranties including merchantability, fitness for a particular purpose, or non-infringement of intellectual property rights.",
    },
    {
      number: "4",
      title: "Limitations of Liability",
      content:
        "In no event shall New Zealand Stays be liable for any damages (including loss of data or profit, or due to business interruption) arising out of the use or inability to use our materials, even if we have been notified of the possibility of such damage.",
    },
    {
      number: "5",
      title: "Accuracy of Materials",
      content:
        "Materials on New Zealand Stays may include technical, typographical, or photographic errors. We do not warrant that materials are accurate, complete, or current, and reserves the right to make changes at any time without notice.",
    },
    {
      number: "6",
      title: "Links to Third-Party Websites",
      content:
        "We have not reviewed all linked sites and are not responsible for their contents. The inclusion of any link does not imply endorsement. Use of any linked website is at your own risk.",
    },
    {
      number: "7",
      title: "Modifications to Terms",
      content:
        "New Zealand Stays may revise these terms at any time without notice. By using this website, you agree to be bound by the then current version of these terms of service.",
    },
    {
      number: "8",
      title: "Governing Law",
      content:
        "These terms are governed by and construed in accordance with the laws of New Zealand, and you irrevocably submit to the exclusive jurisdiction of the courts in this jurisdiction.",
    },
    {
      number: "9",
      title: "User Responsibilities",
      content:
        "You agree to provide accurate information, maintain password confidentiality, use the platform lawfully, respect intellectual property rights, refrain from harassment or abuse, and report any security breaches immediately.",
    },
    {
      number: "10",
      title: "Intellectual Property Rights",
      content:
        "All content on New Zealand Stays, including text, graphics, logos, and software, is protected by international copyright laws. You may not reproduce or distribute any content without prior written permission.",
    },
    {
      number: "11",
      title: "Booking Terms",
      content:
        "When booking through New Zealand Stays, you enter a direct contract with the property owner. We act as an intermediary and are not responsible for property conditions or disputes. All disputes must be resolved through our platform or legal channels.",
    },
    {
      number: "12",
      title: "Payment and Refunds",
      content:
        "All payments must be made through our secure system. Refund eligibility depends on the property's cancellation policy. Refunds are processed within 5-10 business days. We reserve the right to hold payments in case of violations.",
    },
    {
      number: "13",
      title: "User-Generated Content",
      content:
        "By submitting reviews or photos, you grant us a non-exclusive license to use and display this content. You warrant that your content does not infringe third-party rights and is not defamatory or harmful.",
    },
    {
      number: "14",
      title: "Account Termination",
      content:
        "New Zealand Stays reserves the right to suspend or terminate your account for violations, fraudulent activity, or illegal conduct. Upon termination, all rights and licenses are revoked.",
    },
    {
      number: "15",
      title: "Privacy Policy",
      content:
        "Your use is governed by our Privacy Policy. Please review our policy to understand our practices regarding data collection and usage.",
    },
    {
      number: "16",
      title: "Contact Information",
      content:
        "If you have questions about these Terms & Conditions, contact us at legal@newzealandstays.com. We are committed to addressing your concerns promptly and fairly.",
    },
  ];

  return (
    <div className="bg-white">
      <Navbar isTransparent={false} />

      {/* Hero Section */}
      <section className="pt-32 pb-16 px-6 lg:px-12 bg-gradient-to-br from-[var(--alpine-mist)]/10 to-transparent">
        <div className="max-w-4xl mx-auto text-center">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6 }}
          >
            <h1
              className="text-5xl md:text-6xl mb-6 font-bold"
              style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
            >
              Terms & Conditions
            </h1>
            <p className="text-xl text-gray-700">
              Please read these terms carefully before using New Zealand Stays
            </p>
            <p className="text-sm text-gray-600 mt-4">
              Last Updated: February 2026
            </p>
          </motion.div>
        </div>
      </section>

      {/* Content */}
      <section className="py-24 px-6 lg:px-12">
        <div className="max-w-4xl mx-auto space-y-12">
          {sections.map((section, idx) => (
            <motion.div
              key={idx}
              initial={{ opacity: 0, y: 20 }}
              whileInView={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.5 }}
              viewport={{ once: true }}
              className="border-l-4 border-[var(--muted-gold)] pl-8 py-6"
            >
              <div className="flex items-baseline gap-4 mb-3">
                <span
                  className="text-3xl font-bold opacity-20"
                  style={{ color: "var(--deep-forest)" }}
                >
                  {section.number}
                </span>
                <h2
                  className="text-2xl font-bold"
                  style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
                >
                  {section.title}
                </h2>
              </div>
              <p className="text-gray-700 leading-relaxed text-lg">
                {section.content}
              </p>
            </motion.div>
          ))}

          {/* Final Agreement */}
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.5 }}
            viewport={{ once: true }}
            className="bg-[var(--warm-sand)]/10 p-8 rounded-xl border border-[var(--muted-gold)]/30 mt-12"
          >
            <p className="text-gray-800 text-center leading-relaxed">
              By using New Zealand Stays, you acknowledge that you have read, understood, and agree to
              be bound by these Terms & Conditions. If you have any questions, please contact us at{" "}
              <a href="mailto:legal@newzealandstays.com" className="text-[var(--deep-forest)] font-semibold hover:underline">
                legal@newzealandstays.com
              </a>
            </p>
          </motion.div>
        </div>
      </section>

      <Footer />
    </div>
  );
}
