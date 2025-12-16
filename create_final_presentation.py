#!/usr/bin/env python3
"""
Create final presentation with real app screenshots
"""

import os
from PIL import Image
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.enum.text import PP_ALIGN
from pptx.dml.color import RGBColor
from io import BytesIO

# Color scheme
PRIMARY_COLOR = RGBColor(31, 78, 121)
SECONDARY_COLOR = RGBColor(79, 129, 189)
SUCCESS_COLOR = RGBColor(0, 176, 80)
WARNING_COLOR = RGBColor(255, 153, 0)

def add_title_slide(prs, title, subtitle):
    """Add title slide"""
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    background = slide.background
    fill = background.fill
    fill.solid()
    fill.fore_color.rgb = PRIMARY_COLOR
    
    title_box = slide.shapes.add_textbox(Inches(0.5), Inches(2.5), Inches(9), Inches(2))
    title_frame = title_box.text_frame
    title_frame.word_wrap = True
    p = title_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(60)
    p.font.bold = True
    p.font.color.rgb = RGBColor(255, 255, 255)
    p.alignment = PP_ALIGN.CENTER
    
    subtitle_box = slide.shapes.add_textbox(Inches(0.5), Inches(4.7), Inches(9), Inches(2))
    subtitle_frame = subtitle_box.text_frame
    subtitle_frame.word_wrap = True
    p = subtitle_frame.paragraphs[0]
    p.text = subtitle
    p.font.size = Pt(24)
    p.font.color.rgb = RGBColor(200, 200, 200)
    p.alignment = PP_ALIGN.CENTER

def add_full_screenshot_slide(prs, title, image_path):
    """Add a slide with full screenshot"""
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    background = slide.background
    fill = background.fill
    fill.solid()
    fill.fore_color.rgb = RGBColor(255, 255, 255)
    
    # Title bar
    title_shape = slide.shapes.add_shape(1, Inches(0), Inches(0), Inches(10), Inches(0.7))
    title_shape.fill.solid()
    title_shape.fill.fore_color.rgb = PRIMARY_COLOR
    title_shape.line.color.rgb = PRIMARY_COLOR
    
    title_frame = title_shape.text_frame
    p = title_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(32)
    p.font.bold = True
    p.font.color.rgb = RGBColor(255, 255, 255)
    
    # Add screenshot
    try:
        slide.shapes.add_picture(image_path, Inches(0.3), Inches(1), width=Inches(9.4))
    except Exception as e:
        print(f"  Warning: Could not add image {image_path}: {e}")

def add_content_with_image_slide(prs, title, content_lines, image_path, image_right=True):
    """Add content slide with image on side"""
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    background = slide.background
    fill = background.fill
    fill.solid()
    fill.fore_color.rgb = RGBColor(255, 255, 255)
    
    # Title bar
    title_shape = slide.shapes.add_shape(1, Inches(0), Inches(0), Inches(10), Inches(0.8))
    title_shape.fill.solid()
    title_shape.fill.fore_color.rgb = PRIMARY_COLOR
    title_shape.line.color.rgb = PRIMARY_COLOR
    
    title_frame = title_shape.text_frame
    p = title_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(36)
    p.font.bold = True
    p.font.color.rgb = RGBColor(255, 255, 255)
    
    # Add image
    if image_right:
        try:
            slide.shapes.add_picture(image_path, Inches(5.2), Inches(1.2), width=Inches(4.5))
        except:
            pass
        content_box = slide.shapes.add_textbox(Inches(0.3), Inches(1.2), Inches(4.8), Inches(6))
    else:
        try:
            slide.shapes.add_picture(image_path, Inches(0.5), Inches(1.2), width=Inches(4.5))
        except:
            pass
        content_box = slide.shapes.add_textbox(Inches(5.2), Inches(1.2), Inches(4.5), Inches(6))
    
    text_frame = content_box.text_frame
    text_frame.word_wrap = True
    
    for i, line in enumerate(content_lines):
        if i > 0:
            text_frame.add_paragraph()
        p = text_frame.paragraphs[i]
        p.text = line
        p.font.size = Pt(16)
        p.space_after = Pt(10)

def create_final_presentation():
    """Create the final presentation with real screenshots"""
    print("📊 Creating final presentation with real screenshots...")
    
    prs = Presentation()
    prs.slide_width = Inches(10)
    prs.slide_height = Inches(7.5)
    
    # Slide 1: Title
    print("  Slide 1: Title Slide...")
    add_title_slide(prs, "🔐 Secure File Sharing System", 
                   "Complete Live Application Demo\n\nDecember 5, 2025")
    
    # Slide 2: Login Page
    print("  Slide 2: Login Interface...")
    if os.path.exists("screenshot_1_login.png"):
        add_full_screenshot_slide(prs, "🔐 User Authentication - Login", "screenshot_1_login.png")
    else:
        print("    Warning: Login screenshot not found")
    
    # Slide 3: Registration Page
    print("  Slide 3: Registration Interface...")
    if os.path.exists("screenshot_2_register.png"):
        add_full_screenshot_slide(prs, "📝 User Registration", "screenshot_2_register.png")
    else:
        print("    Warning: Registration screenshot not found")
    
    # Slide 4: Dashboard
    print("  Slide 4: Dashboard...")
    if os.path.exists("screenshot_3_dashboard.png"):
        add_full_screenshot_slide(prs, "📊 Application Dashboard", "screenshot_3_dashboard.png")
    else:
        print("    Warning: Dashboard screenshot not found")
    
    # Slide 5: Files Interface
    print("  Slide 5: Files Management...")
    if os.path.exists("screenshot_4_files.png"):
        add_full_screenshot_slide(prs, "📁 File Management Interface", "screenshot_4_files.png")
    else:
        print("    Warning: Files screenshot not found")
    
    # Slide 6: Security Features
    print("  Slide 6: Security Features...")
    add_content_with_image_slide(prs, "🔐 Security Implementation", [
        "Encryption:",
        "✅ AES-256-CBC per file",
        "✅ Random 256-bit keys",
        "✅ Random 128-bit IVs",
        "",
        "Authentication:",
        "✅ Bcrypt password (12 rounds)",
        "✅ Session-based auth",
        "",
        "Authorization:",
        "✅ Role-based policies",
        "✅ Instant access revocation"
    ], "screenshot_3_dashboard.png" if os.path.exists("screenshot_3_dashboard.png") else None, image_right=True)
    
    # Slide 7: Key Features
    print("  Slide 7: Key Features...")
    add_content_with_image_slide(prs, "✨ Key Features & Benefits", [
        "File Management:",
        "✅ Upload & download",
        "✅ File versioning",
        "✅ Preview capability",
        "",
        "Sharing & Collaboration:",
        "✅ Individual sharing",
        "✅ Group sharing",
        "✅ Real-time comments",
        "",
        "Security & Compliance:",
        "✅ Complete audit trail",
        "✅ Download logging",
        "✅ Role-based access"
    ], "screenshot_4_files.png" if os.path.exists("screenshot_4_files.png") else None, image_right=False)
    
    # Slide 8: CIA Triad Coverage
    print("  Slide 8: CIA Triad Analysis...")
    add_content_with_image_slide(prs, "🛡️ CIA Triad Security Coverage", [
        "🔐 CONFIDENTIALITY (20 Functions)",
        "✅ AES-256-CBC encryption",
        "✅ Password protection",
        "✅ Role-based access control",
        "",
        "✅ INTEGRITY (20 Functions)",
        "✅ SHA-256 hash verification",
        "✅ File versioning",
        "✅ Complete audit trail",
        "",
        "🟢 AVAILABILITY (31 Functions)",
        "✅ 24/7 file access",
        "✅ Group collaboration",
        "✅ Instant revocation"
    ], "screenshot_3_dashboard.png" if os.path.exists("screenshot_3_dashboard.png") else None, image_right=True)
    
    # Slide 9: Use Cases
    print("  Slide 9: Real-World Applications...")
    add_content_with_image_slide(prs, "🌍 Industry Use Cases", [
        "🏥 Healthcare",
        "→ Patient records, HIPAA compliance",
        "",
        "⚖️ Legal",
        "→ Contracts, confidential docs",
        "",
        "💰 Finance",
        "→ Reports, compliance docs",
        "",
        "🎓 Education",
        "→ Assignments, research",
        "",
        "🏢 Enterprise",
        "→ Confidential memos, clients"
    ], "screenshot_4_files.png" if os.path.exists("screenshot_4_files.png") else None, image_right=False)
    
    # Slide 10: Statistics
    print("  Slide 10: Project Statistics...")
    add_content_with_image_slide(prs, "📊 Project Statistics", [
        "Codebase Metrics:",
        "• 40+ PHP files",
        "• 12 Models",
        "• 50+ API routes",
        "• 10,000+ lines of code",
        "",
        "Security Metrics:",
        "• 71 Security functions",
        "• 26 Audit actions",
        "• 15+ Database tables",
        "",
        "Development:",
        "• 5+ Documentation guides",
        "• Comprehensive test suite"
    ], "screenshot_3_dashboard.png" if os.path.exists("screenshot_3_dashboard.png") else None, image_right=True)
    
    # Slide 11: Technology Stack
    print("  Slide 11: Technology Stack...")
    add_content_with_image_slide(prs, "⚙️ Technology Stack", [
        "Backend:",
        "• Laravel 11 Framework",
        "• PHP 8.2+",
        "• Eloquent ORM",
        "",
        "Database:",
        "• MySQL 8.0+",
        "• Optimized queries",
        "• Full indexing",
        "",
        "Frontend:",
        "• Bootstrap 5",
        "• Responsive design",
        "• Modern UI/UX"
    ], "screenshot_4_files.png" if os.path.exists("screenshot_4_files.png") else None, image_right=False)
    
    # Slide 12: Deployment Ready
    print("  Slide 12: Production Ready...")
    add_content_with_image_slide(prs, "🚀 Deployment Ready", [
        "System Requirements:",
        "✅ PHP 8.0+ with OpenSSL",
        "✅ MySQL 8.0+",
        "✅ Apache/Nginx",
        "✅ Composer 2.0+",
        "",
        "Installation (5 minutes):",
        "1. composer install",
        "2. Configure .env",
        "3. php artisan migrate",
        "4. php artisan serve",
        "",
        "✅ Docker ready",
        "✅ CI/CD compatible"
    ], "screenshot_3_dashboard.png" if os.path.exists("screenshot_3_dashboard.png") else None, image_right=True)
    
    # Slide 13: Before vs After
    print("  Slide 13: Feature Comparison...")
    add_content_with_image_slide(prs, "📈 Feature Comparison", [
        "Before:",
        "❌ Basic file upload",
        "❌ No encryption",
        "❌ No access control",
        "❌ No audit trail",
        "",
        "After:",
        "✅ AES-256-CBC encrypted",
        "✅ Role-based access",
        "✅ 26 audited actions",
        "✅ Group collaboration",
        "✅ Instant revocation",
        "✅ GDPR compliant"
    ], "screenshot_4_files.png" if os.path.exists("screenshot_4_files.png") else None, image_right=False)
    
    # Slide 14: Roadmap
    print("  Slide 14: Future Roadmap...")
    add_content_with_image_slide(prs, "🗺️ Roadmap & Future Plans", [
        "Short Term:",
        "□ Two-factor authentication",
        "□ OAuth2 integration",
        "□ File watermarking",
        "",
        "Medium Term:",
        "□ Digital signatures",
        "□ Biometric authentication",
        "□ Mobile app (React Native)",
        "",
        "Long Term:",
        "□ Advanced analytics",
        "□ Custom branding",
        "□ Multi-language support"
    ], "screenshot_3_dashboard.png" if os.path.exists("screenshot_3_dashboard.png") else None, image_right=True)
    
    # Slide 15: Conclusion
    print("  Slide 15: Conclusion...")
    add_title_slide(prs, "🎉 Thank You!", 
                   "Complete, Production-Ready Secure File Sharing System\n\nWith Military-Grade AES-256-CBC Encryption\n\n📧 Questions?")
    
    # Save presentation
    output_path = os.path.join(os.getcwd(), 'PRESENTATION_FINAL.pptx')
    prs.save(output_path)
    
    print("\n✅ Final presentation created successfully!")
    print(f"📊 Total slides: {len(prs.slides)}")
    print(f"📁 File: {output_path}")
    print(f"📸 Screenshots embedded: 4 real app screenshots")

if __name__ == '__main__':
    create_final_presentation()
