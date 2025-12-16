#!/usr/bin/env python3
"""
Create an enhanced PowerPoint presentation with images and engaging visuals
"""

from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.enum.text import PP_ALIGN
from pptx.dml.color import RGBColor
from PIL import Image, ImageDraw, ImageFont
import io

# Color scheme
PRIMARY_COLOR = RGBColor(31, 78, 121)      # Dark Blue
SECONDARY_COLOR = RGBColor(79, 129, 189)   # Light Blue
ACCENT_COLOR = RGBColor(192, 0, 0)         # Red
SUCCESS_COLOR = RGBColor(0, 176, 80)       # Green
WARNING_COLOR = RGBColor(255, 153, 0)      # Orange
TEXT_COLOR = RGBColor(0, 0, 0)             # Black
LIGHT_TEXT = RGBColor(255, 255, 255)       # White

def create_image(width, height, color, text="", icon=""):
    """Create a simple image with text/icon"""
    img = Image.new('RGB', (width, height), color=color)
    draw = ImageDraw.Draw(img)
    
    if text:
        try:
            font = ImageFont.truetype("arial.ttf", 40)
        except:
            font = ImageFont.load_default()
        
        bbox = draw.textbbox((0, 0), text, font=font)
        text_width = bbox[2] - bbox[0]
        text_height = bbox[3] - bbox[1]
        x = (width - text_width) // 2
        y = (height - text_height) // 2
        draw.text((x, y), text, fill=(255, 255, 255), font=font)
    
    return img

def create_encryption_diagram():
    """Create encryption process diagram"""
    img = Image.new('RGB', (1000, 600), color=(240, 240, 240))
    draw = ImageDraw.Draw(img)
    
    try:
        font_title = ImageFont.truetype("arial.ttf", 28)
        font_text = ImageFont.truetype("arial.ttf", 20)
    except:
        font_title = ImageFont.load_default()
        font_text = ImageFont.load_default()
    
    # Title
    draw.text((50, 20), "File Encryption Process", fill=(31, 78, 121), font=font_title)
    
    # Steps
    steps = [
        ("1", "Upload File", 80, 120),
        ("2", "Generate Key", 280, 120),
        ("3", "Encrypt", 480, 120),
        ("4", "Hash SHA-256", 680, 120),
        ("5", "Store Safe", 880, 120)
    ]
    
    for num, text, x, y in steps:
        # Circle
        draw.ellipse([x-25, y-25, x+25, y+25], fill=(79, 129, 189), outline=(31, 78, 121))
        draw.text((x-8, y-8), num, fill=(255, 255, 255), font=font_text)
        # Label
        draw.text((x-40, y+50), text, fill=(0, 0, 0), font=font_text)
        # Arrow
        if x < 880:
            draw.line([(x+35, y), (x+95, y)], fill=(31, 78, 121), width=3)
            draw.polygon([(x+95, y), (x+85, y-8), (x+85, y+8)], fill=(31, 78, 121))
    
    return img

def create_cia_triad():
    """Create CIA Triad visualization"""
    img = Image.new('RGB', (800, 700), color=(255, 255, 255))
    draw = ImageDraw.Draw(img)
    
    try:
        font_title = ImageFont.truetype("arial.ttf", 32)
        font_text = ImageFont.truetype("arial.ttf", 18)
    except:
        font_title = ImageFont.load_default()
        font_text = ImageFont.load_default()
    
    # Title
    draw.text((150, 20), "CIA Triad", fill=(31, 78, 121), font=font_title)
    
    # Triangle points
    center_x, center_y = 400, 400
    radius = 200
    
    # Top vertex (Confidentiality)
    c_x, c_y = center_x, center_y - radius
    # Bottom left (Integrity)
    i_x, i_y = center_x - radius, center_y + radius//2
    # Bottom right (Availability)
    a_x, a_y = center_x + radius, center_y + radius//2
    
    # Draw triangle
    draw.polygon([(c_x, c_y), (i_x, i_y), (a_x, a_y)], fill=(79, 129, 189), outline=(31, 78, 121))
    draw.line([(c_x, c_y), (i_x, i_y)], fill=(31, 78, 121), width=3)
    draw.line([(i_x, i_y), (a_x, a_y)], fill=(31, 78, 121), width=3)
    draw.line([(a_x, a_y), (c_x, c_y)], fill=(31, 78, 121), width=3)
    
    # Labels
    draw.text((c_x-80, c_y-80), "🔐 CONFIDENTIALITY\n20 Functions", fill=(255, 255, 255), font=font_text)
    draw.text((i_x-120, i_y+40), "✅ INTEGRITY\n20 Functions", fill=(255, 255, 255), font=font_text)
    draw.text((a_x-80, a_y+40), "🟢 AVAILABILITY\n31 Functions", fill=(255, 255, 255), font=font_text)
    
    return img

def create_role_hierarchy():
    """Create role hierarchy diagram"""
    img = Image.new('RGB', (900, 700), color=(255, 255, 255))
    draw = ImageDraw.Draw(img)
    
    try:
        font_title = ImageFont.truetype("arial.ttf", 32)
        font_text = ImageFont.truetype("arial.ttf", 20)
        font_small = ImageFont.truetype("arial.ttf", 14)
    except:
        font_title = ImageFont.load_default()
        font_text = ImageFont.load_default()
        font_small = ImageFont.load_default()
    
    # Title
    draw.text((200, 20), "Role Hierarchy", fill=(31, 78, 121), font=font_title)
    
    # Owner (Top)
    draw.rectangle([350, 100, 550, 160], fill=(192, 0, 0), outline=(31, 78, 121), width=3)
    draw.text((380, 115), "👑 OWNER", fill=(255, 255, 255), font=font_text)
    draw.line([(450, 160), (450, 220)], fill=(31, 78, 121), width=2)
    
    # Manager (Middle)
    draw.rectangle([300, 220, 500, 280], fill=(79, 129, 189), outline=(31, 78, 121), width=3)
    draw.text((325, 235), "🔧 MANAGER", fill=(255, 255, 255), font=font_text)
    draw.line([(400, 280), (450, 340)], fill=(31, 78, 121), width=2)
    
    # Member (Bottom)
    draw.rectangle([400, 340, 600, 400], fill=(192, 192, 192), outline=(31, 78, 121), width=3)
    draw.text((420, 355), "👤 MEMBER", fill=(255, 255, 255), font=font_text)
    
    # Permissions
    draw.text((50, 120), "Full Control\nDelete Group\nManage Roles", fill=(0, 0, 0), font=font_small)
    draw.text((520, 240), "Approve Requests\nManage Files\nInvite Users", fill=(0, 0, 0), font=font_small)
    draw.text((50, 360), "View Files\nShare Files\nPost Comments", fill=(0, 0, 0), font=font_small)
    
    return img

def create_security_layers():
    """Create security layers diagram"""
    img = Image.new('RGB', (900, 700), color=(255, 255, 255))
    draw = ImageDraw.Draw(img)
    
    try:
        font_title = ImageFont.truetype("arial.ttf", 32)
        font_text = ImageFont.truetype("arial.ttf", 18)
    except:
        font_title = ImageFont.load_default()
        font_text = ImageFont.load_default()
    
    # Title
    draw.text((200, 20), "Security Layers", fill=(31, 78, 121), font=font_title)
    
    # Layers
    layers = [
        ("Layer 1: Authentication", "Login & Password", (192, 0, 0)),
        ("Layer 2: Authorization", "Role-Based Access", (255, 153, 0)),
        ("Layer 3: Encryption", "AES-256-CBC", (0, 176, 80)),
        ("Layer 4: Integrity", "SHA-256 Hashing", (79, 129, 189)),
        ("Layer 5: Audit", "Logging & Monitoring", (31, 78, 121))
    ]
    
    y_pos = 100
    for title, desc, color in layers:
        draw.rectangle([50, y_pos, 850, y_pos+90], fill=color, outline=(31, 78, 121), width=2)
        draw.text((100, y_pos+20), title, fill=(255, 255, 255), font=font_text)
        draw.text((100, y_pos+50), desc, fill=(255, 255, 255), font=font_text)
        y_pos += 110
    
    return img

def create_file_sharing_comparison():
    """Create file sharing comparison"""
    img = Image.new('RGB', (1000, 600), color=(255, 255, 255))
    draw = ImageDraw.Draw(img)
    
    try:
        font_title = ImageFont.truetype("arial.ttf", 28)
        font_text = ImageFont.truetype("arial.ttf", 20)
        font_small = ImageFont.truetype("arial.ttf", 16)
    except:
        font_title = ImageFont.load_default()
        font_text = ImageFont.load_default()
        font_small = ImageFont.load_default()
    
    # Title
    draw.text((150, 20), "File Sharing Comparison", fill=(31, 78, 121), font=font_title)
    
    # Left side - Individual
    draw.rectangle([50, 100, 450, 550], fill=(240, 240, 240), outline=(31, 78, 121), width=2)
    draw.text((80, 120), "Individual Sharing", fill=(192, 0, 0), font=font_text)
    draw.text((80, 180), "User A\n        ↓\n    Share\n        ↓\nUser B, C, D\n(Separate each)", 
              fill=(0, 0, 0), font=font_small)
    draw.text((80, 430), "❌ Manual effort\n❌ Inconsistent\n❌ Hard to revoke", 
              fill=(192, 0, 0), font=font_small)
    
    # Right side - Group
    draw.rectangle([520, 100, 920, 550], fill=(240, 255, 240), outline=(0, 176, 80), width=2)
    draw.text((550, 120), "Group Sharing", fill=(0, 176, 80), font=font_text)
    draw.text((550, 180), "User A\n        ↓\n   Share with\n      GROUP\n        ↓\nAll Members\n(Instant!)", 
              fill=(0, 0, 0), font=font_small)
    draw.text((550, 430), "✅ Instant access\n✅ Consistent\n✅ Easy revocation", 
              fill=(0, 176, 80), font=font_small)
    
    return img

def create_audit_trail():
    """Create audit trail visualization"""
    img = Image.new('RGB', (1000, 600), color=(255, 255, 255))
    draw = ImageDraw.Draw(img)
    
    try:
        font_title = ImageFont.truetype("arial.ttf", 28)
        font_text = ImageFont.truetype("arial.ttf", 18)
        font_small = ImageFont.truetype("arial.ttf", 14)
    except:
        font_title = ImageFont.load_default()
        font_text = ImageFont.load_default()
        font_small = ImageFont.load_default()
    
    # Title
    draw.text((150, 20), "Audit Trail - 26 Tracked Actions", fill=(31, 78, 121), font=font_title)
    
    # Categories
    categories = [
        ("Authentication", ["Login", "Logout", "Failed Password"], (79, 129, 189)),
        ("Files", ["Upload", "Download", "Delete"], (0, 176, 80)),
        ("Sharing", ["Share File", "Revoke Access", "Change Perm"], (255, 153, 0)),
        ("Groups", ["Member Add", "Member Remove", "Role Change"], (192, 0, 0))
    ]
    
    x_pos = 50
    for category, actions, color in categories:
        # Category box
        draw.rectangle([x_pos, 100, x_pos+200, 520], fill=color, outline=(31, 78, 121), width=2)
        draw.text((x_pos+20, 120), category, fill=(255, 255, 255), font=font_text)
        
        y_pos = 170
        for action in actions:
            draw.rectangle([x_pos+10, y_pos, x_pos+190, y_pos+60], fill=(255, 255, 255), outline=(255, 255, 255))
            draw.text((x_pos+20, y_pos+15), action, fill=(0, 0, 0), font=font_small)
            y_pos += 80
        
        x_pos += 230
    
    return img

def create_data_protection():
    """Create data protection visualization"""
    img = Image.new('RGB', (1000, 600), color=(255, 255, 255))
    draw = ImageDraw.Draw(img)
    
    try:
        font_title = ImageFont.truetype("arial.ttf", 28)
        font_text = ImageFont.truetype("arial.ttf", 20)
    except:
        font_title = ImageFont.load_default()
        font_text = ImageFont.load_default()
    
    # Title
    draw.text((150, 20), "Data Protection Privacy", fill=(31, 78, 121), font=font_title)
    
    # File box
    draw.rectangle([100, 150, 900, 250], fill=(79, 129, 189), outline=(31, 78, 121), width=3)
    draw.text((350, 180), "ENCRYPTED FILE", fill=(255, 255, 255), font=font_text)
    
    # Protection layers
    layers = [
        ("🔐 Stored Encrypted", 150, (0, 176, 80)),
        ("🚫 Outside Web Root", 350, (0, 176, 80)),
        ("🔒 Permission 0600", 550, (0, 176, 80)),
        ("✅ Never Plain Text", 750, (0, 176, 80))
    ]
    
    for label, x, color in layers:
        draw.rectangle([x-50, 320, x+200, 400], fill=color, outline=(31, 78, 121), width=2)
        draw.text((x-40, 345), label, fill=(255, 255, 255), font=font_text)
    
    # Privacy info
    draw.rectangle([100, 450, 900, 560], fill=(240, 240, 240), outline=(31, 78, 121), width=2)
    draw.text((120, 470), "Privacy by Design:", fill=(31, 78, 121), font=font_text)
    draw.text((120, 510), "❌ No emails/phones displayed  |  ✅ Only name & department  |  ✅ No sensitive data in logs", 
              fill=(0, 0, 0), font=font_text)
    
    return img

def add_title_slide(prs, title, subtitle):
    """Add an engaging title slide"""
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    background = slide.background
    fill = background.fill
    fill.solid()
    fill.fore_color.rgb = PRIMARY_COLOR
    
    # Add gradient effect with shapes
    shape = slide.shapes.add_shape(1, Inches(0), Inches(0), Inches(10), Inches(1.5))
    shape.fill.solid()
    shape.fill.fore_color.rgb = SECONDARY_COLOR
    shape.line.color.rgb = SECONDARY_COLOR
    
    # Title
    title_box = slide.shapes.add_textbox(Inches(0.5), Inches(2.5), Inches(9), Inches(2))
    title_frame = title_box.text_frame
    title_frame.word_wrap = True
    p = title_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(60)
    p.font.bold = True
    p.font.color.rgb = RGBColor(255, 255, 255)
    p.alignment = PP_ALIGN.CENTER
    
    # Subtitle
    subtitle_box = slide.shapes.add_textbox(Inches(0.5), Inches(4.7), Inches(9), Inches(2))
    subtitle_frame = subtitle_box.text_frame
    subtitle_frame.word_wrap = True
    p = subtitle_frame.paragraphs[0]
    p.text = subtitle
    p.font.size = Pt(24)
    p.font.color.rgb = RGBColor(200, 200, 200)
    p.alignment = PP_ALIGN.CENTER

def add_content_slide_with_image(prs, title, content_lines, image_obj=None, image_right=True):
    """Add content slide with optional image"""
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
    
    # Title text
    title_frame = title_shape.text_frame
    p = title_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(36)
    p.font.bold = True
    p.font.color.rgb = RGBColor(255, 255, 255)
    p.space_before = Pt(5)
    p.space_after = Pt(5)
    
    if image_obj:
        # Add image
        img_stream = io.BytesIO()
        image_obj.save(img_stream, format='PNG')
        img_stream.seek(0)
        
        if image_right:
            slide.shapes.add_picture(img_stream, Inches(5.2), Inches(1.2), width=Inches(4.5))
            content_width = 5
        else:
            slide.shapes.add_picture(img_stream, Inches(0.5), Inches(1.2), width=Inches(4.5))
            content_width = 5
        
        # Content
        if image_right:
            content_box = slide.shapes.add_textbox(Inches(0.3), Inches(1.2), Inches(4.8), Inches(6))
        else:
            content_box = slide.shapes.add_textbox(Inches(5.2), Inches(1.2), Inches(4.8), Inches(6))
    else:
        content_box = slide.shapes.add_textbox(Inches(0.5), Inches(1.2), Inches(9), Inches(6.3))
    
    text_frame = content_box.text_frame
    text_frame.word_wrap = True
    
    for i, line in enumerate(content_lines):
        if i > 0:
            text_frame.add_paragraph()
        p = text_frame.paragraphs[i]
        p.text = line
        p.font.size = Pt(16)
        p.font.color.rgb = TEXT_COLOR
        p.space_after = Pt(10)

def create_enhanced_presentation():
    """Create the enhanced PowerPoint presentation"""
    prs = Presentation()
    prs.slide_width = Inches(10)
    prs.slide_height = Inches(7.5)
    
    print("📊 Creating presentation...")
    
    # Slide 1: Title
    print("  Slide 1: Title Slide...")
    add_title_slide(prs, "🔐 Secure File Sharing System", 
                   "Military-Grade Security with AES-256-CBC Encryption\n\nDecember 5, 2025")
    
    # Slide 2: Problem & Solution
    print("  Slide 2: Problem & Solution...")
    add_content_slide_with_image(prs, "Problem Statement & Motivation", [
        "The Challenge:",
        "• Organizations need secure file sharing",
        "• Risk of unauthorized access",
        "• Need for audit trails",
        "",
        "Our Solution:",
        "✅ Military-grade AES-256-CBC encryption",
        "✅ Role-based access control",
        "✅ Complete audit trail (26 actions)",
        "✅ Collaborative group features",
        "✅ Instant access revocation"
    ], create_image(400, 300, (0, 176, 80), "🛡️ SECURE", ""))
    
    # Slide 3: Project Overview
    print("  Slide 3: Project Overview...")
    add_content_slide_with_image(prs, "Project Overview - By The Numbers", [
        "📊 Statistics:",
        "• 71 Security Functions",
        "• 26 Tracked Audit Actions",
        "• 15+ Database Tables",
        "• 50+ API Routes",
        "• 10,000+ Lines of Code",
        "",
        "🔧 Tech Stack:",
        "Laravel 11 | PHP 8.2 | MySQL 8.0"
    ], create_image(400, 300, (79, 129, 189), "71", ""), image_right=False)
    
    # Slide 4: CIA Triad
    print("  Slide 4: CIA Triad...")
    add_content_slide_with_image(prs, "CIA Triad Implementation", [
        "🔐 CONFIDENTIALITY (20 Functions)",
        "✅ AES-256-CBC encryption",
        "✅ Password-protected sharing",
        "✅ Role-based access control",
        "",
        "✅ INTEGRITY (20 Functions)",
        "✅ SHA-256 hash verification",
        "✅ File versioning & audit logs",
        "",
        "🟢 AVAILABILITY (31 Functions)",
        "✅ 24/7 access | ✅ Group collaboration"
    ], create_cia_triad(), image_right=True)
    
    # Slide 5: Encryption Process
    print("  Slide 5: Encryption Process...")
    add_content_slide_with_image(prs, "Encryption & Security Process", [
        "Every file goes through:",
        "",
        "1. Upload & Validation",
        "2. Generate random 256-bit key",
        "3. Generate random 128-bit IV",
        "4. Encrypt with AES-256-CBC",
        "5. Compute SHA-256 hash",
        "6. Secure storage",
        "",
        "🔒 Files NEVER stored unencrypted!"
    ], create_encryption_diagram(), image_right=False)
    
    # Slide 6: Role Hierarchy
    print("  Slide 6: Role Hierarchy...")
    add_content_slide_with_image(prs, "User Roles & Permissions", [
        "Three-Level Access Control:",
        "",
        "👑 OWNER",
        "✅ Full control | Delete group",
        "✅ Manage roles | Approve requests",
        "",
        "🔧 MANAGER",
        "✅ Approve requests | Manage files",
        "✅ Invite users",
        "",
        "👤 MEMBER",
        "✅ View & share files | Post comments"
    ], create_role_hierarchy(), image_right=True)
    
    # Slide 7: Security Layers
    print("  Slide 7: Security Layers...")
    add_content_slide_with_image(prs, "Multi-Layer Security Architecture", [
        "Defense in Depth Approach:",
        "",
        "Layer 1: Authentication",
        "Layer 2: Authorization (RBAC)",
        "Layer 3: Encryption (AES-256-CBC)",
        "Layer 4: Integrity (SHA-256)",
        "Layer 5: Audit & Monitoring",
        "",
        "✅ Every layer independent",
        "✅ Compromise of one doesn't break others"
    ], create_security_layers(), image_right=False)
    
    # Slide 8: File Sharing Comparison
    print("  Slide 8: File Sharing Comparison...")
    add_content_slide_with_image(prs, "Individual vs Group File Sharing", [
        "Traditional Approach:",
        "❌ Share with each user individually",
        "❌ Manual effort for each person",
        "❌ Hard to revoke all at once",
        "",
        "Group Sharing (Our Solution):",
        "✅ Share with entire group instantly",
        "✅ All members get access at once",
        "✅ Instant revocation for all",
        "✅ Consistent permissions"
    ], create_file_sharing_comparison(), image_right=True)
    
    # Slide 9: Audit Trail
    print("  Slide 9: Audit Trail...")
    add_content_slide_with_image(prs, "Complete Audit Trail - 26 Actions Tracked", [
        "Every action is logged:",
        "",
        "🔐 Authentication Events",
        "📁 File Operations",
        "🔗 Sharing & Permissions",
        "👥 Group Management",
        "",
        "Log Details:",
        "✅ User ID | ✅ IP Address",
        "✅ User Agent | ✅ Timestamp",
        "",
        "Perfect for compliance & forensics!"
    ], create_audit_trail(), image_right=False)
    
    # Slide 10: Data Protection
    print("  Slide 10: Data Protection...")
    add_content_slide_with_image(prs, "Privacy by Design - Data Protection", [
        "🔐 File Privacy:",
        "✅ Encrypted at rest",
        "✅ Outside web root",
        "✅ Permissions: 0600 (owner only)",
        "",
        "👤 Personal Data Protection:",
        "❌ Never display emails",
        "❌ Never display phone numbers",
        "✅ Show only: name, department",
        "",
        "✅ GDPR-aligned | ✅ No data leakage"
    ], create_data_protection(), image_right=True)
    
    # Slide 11: Technology Stack
    print("  Slide 11: Technology Stack...")
    add_content_slide_with_image(prs, "Why These Technologies?", [
        "💻 Laravel 11",
        "✅ Built-in security (CSRF, XSS protection)",
        "✅ Eloquent ORM prevents SQL injection",
        "",
        "🔐 AES-256-CBC",
        "✅ Military-grade encryption",
        "✅ Hardware-accelerated",
        "",
        "💾 MySQL 8.0",
        "✅ Enterprise-grade database",
        "✅ ACID compliance"
    ], create_image(400, 300, (192, 0, 0), "⚙️ TECH", ""))
    
    # Slide 12: Real-World Applications
    print("  Slide 12: Real-World Applications...")
    add_content_slide_with_image(prs, "Industry Use Cases", [
        "🏥 Healthcare",
        "→ Patient records, HIPAA compliance",
        "",
        "⚖️ Legal",
        "→ Contracts, confidential agreements",
        "",
        "💰 Finance",
        "→ Reports, tax documents, compliance",
        "",
        "🎓 Education",
        "→ Assignments, thesis collaboration",
        "",
        "🏢 Enterprise",
        "→ Confidential memos, client work"
    ], create_image(400, 300, (255, 153, 0), "🌍", ""))
    
    # Slide 13: Group Collaboration
    print("  Slide 13: Group Collaboration...")
    add_content_slide_with_image(prs, "Collaborative Features", [
        "📁 Group File Sharing",
        "✅ Share files with entire group",
        "✅ Instant access for all members",
        "",
        "💬 Real-Time Comments",
        "✅ Team discussion thread",
        "✅ Edit/delete capabilities",
        "",
        "👥 Member Management",
        "✅ Approve/reject requests",
        "✅ Promote/demote roles",
        "✅ Instant access revocation"
    ], create_image(400, 300, (0, 176, 80), "👥", ""))
    
    # Slide 14: Key Achievements
    print("  Slide 14: Key Achievements...")
    add_content_slide_with_image(prs, "Project Achievements ✅", [
        "✅ 71 security functions implemented",
        "✅ Military-grade encryption system",
        "✅ Role-based access control",
        "✅ Group collaboration features",
        "✅ 26 tracked audit actions",
        "✅ File versioning system",
        "✅ Password-protected sharing (2 modes)",
        "✅ Instant access revocation",
        "✅ Privacy by design",
        "✅ Production-ready system"
    ], create_image(400, 300, (0, 176, 80), "✅", ""))
    
    # Slide 15: Deployment
    print("  Slide 15: Deployment...")
    add_content_slide_with_image(prs, "Quick Deployment (5 minutes)", [
        "1️⃣ composer install",
        "2️⃣ Configure .env file",
        "3️⃣ php artisan migrate --seed",
        "4️⃣ Create encrypted-files directory",
        "5️⃣ php artisan serve",
        "",
        "System Requirements:",
        "• PHP 8.0+ with OpenSSL",
        "• MySQL 8.0+",
        "• Apache/Nginx"
    ], create_image(400, 300, (79, 129, 189), "🚀", ""))
    
    # Slide 16: Performance Metrics
    print("  Slide 16: Performance Metrics...")
    add_content_slide_with_image(prs, "Performance & Scalability", [
        "⚡ Performance Metrics:",
        "• Page load time: < 500ms",
        "• Encryption overhead: ~10-15%",
        "• Supports 1000+ users",
        "• Handles 100MB+ files",
        "",
        "📈 Scalability:",
        "✅ Horizontal scaling ready",
        "✅ Load balancer support",
        "✅ Database replication capable",
        "✅ CDN-ready architecture"
    ], create_image(400, 300, (255, 153, 0), "📊", ""))
    
    # Slide 17: Future Roadmap
    print("  Slide 17: Future Roadmap...")
    add_content_slide_with_image(prs, "Roadmap & Future Enhancements", [
        "🔄 Planned Features:",
        "□ Two-factor authentication (2FA)",
        "□ OAuth2 integration",
        "□ File watermarking",
        "□ Digital signatures",
        "□ Biometric authentication",
        "",
        "📱 Extended Platforms:",
        "□ Mobile app (React Native)",
        "□ Advanced analytics dashboard",
        "□ Custom branding"
    ], create_image(400, 300, (192, 0, 0), "🗺️", ""))
    
    # Slide 18: Lessons Learned
    print("  Slide 18: Lessons Learned...")
    add_content_slide_with_image(prs, "Lessons Learned", [
        "🎓 Technical Insights:",
        "✅ Use proven encryption libraries",
        "✅ Per-file random keys essential",
        "✅ Permission checks on every endpoint",
        "",
        "🔐 Security Lessons:",
        "✅ Defense in depth approach",
        "✅ Principle of least privilege",
        "✅ Privacy by design",
        "",
        "💡 Development Lessons:",
        "✅ Start with security from day one",
        "✅ Test security as much as functionality"
    ], create_image(400, 300, (0, 176, 80), "💡", ""))
    
    # Slide 19: Statistics
    print("  Slide 19: Statistics...")
    add_content_slide_with_image(prs, "Project Statistics", [
        "📝 Codebase Metrics:",
        "• PHP Files: 40+",
        "• Models: 12",
        "• Controllers: 8",
        "• Database Tables: 15+",
        "• API Routes: 50+",
        "",
        "📊 Development Metrics:",
        "• Lines of Code: 10,000+",
        "• Security Functions: 71",
        "• Documentation: 5+ guides",
        "• Test Coverage: Comprehensive"
    ], create_image(400, 300, (79, 129, 189), "📊", ""))
    
    # Slide 20: Q&A
    print("  Slide 20: Q&A...")
    add_title_slide(prs, "Questions & Discussion", "🎯 Let's Talk About Security!\n\nThank You! 🎉")
    
    # Save presentation with full path
    import os
    output_path = os.path.join(os.getcwd(), 'PRESENTATION_ENHANCED.pptx')
    prs.save(output_path)
    print("\n✅ Enhanced PowerPoint presentation created!")
    print(f"📊 Total slides: {len(prs.slides)}")
    print(f"📁 File: {output_path}")

if __name__ == '__main__':
    create_enhanced_presentation()
