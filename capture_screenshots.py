#!/usr/bin/env python3
"""
Capture real screenshots from the running Laravel app
"""

import time
import os
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.chrome.service import Service
from webdriver_manager.chrome import ChromeDriverManager

def capture_app_screenshots():
    """Capture screenshots from the running app"""
    
    # Initialize Chrome driver
    print("🌐 Initializing browser...")
    options = webdriver.ChromeOptions()
    options.add_argument('--start-maximized')
    options.add_argument('--disable-blink-features=AutomationControlled')
    
    try:
        driver = webdriver.Chrome(
            service=Service(ChromeDriverManager().install()),
            options=options
        )
    except Exception as e:
        print(f"❌ Error initializing driver: {e}")
        print("   Note: Real screenshots require Chrome/Chromium browser")
        return False
    
    try:
        base_url = "http://localhost:8000"
        screenshots = []
        
        # Screenshot 1: Login page
        print("📸 Capturing Login page...")
        driver.get(f"{base_url}/login")
        time.sleep(2)
        driver.save_screenshot("screenshot_1_login.png")
        screenshots.append("screenshot_1_login.png")
        print("  ✅ Login page saved")
        
        # Screenshot 2: Registration
        print("📸 Capturing Registration page...")
        driver.get(f"{base_url}/register")
        time.sleep(2)
        driver.save_screenshot("screenshot_2_register.png")
        screenshots.append("screenshot_2_register.png")
        print("  ✅ Registration page saved")
        
        # Screenshot 3: Dashboard (if logged in)
        print("📸 Capturing Dashboard...")
        driver.get(f"{base_url}/dashboard")
        time.sleep(2)
        try:
            driver.save_screenshot("screenshot_3_dashboard.png")
            screenshots.append("screenshot_3_dashboard.png")
            print("  ✅ Dashboard saved")
        except:
            print("  ⚠️ Dashboard not accessible (login required)")
        
        # Screenshot 4: Files page
        print("📸 Capturing Files page...")
        driver.get(f"{base_url}/files")
        time.sleep(2)
        try:
            driver.save_screenshot("screenshot_4_files.png")
            screenshots.append("screenshot_4_files.png")
            print("  ✅ Files page saved")
        except:
            print("  ⚠️ Files page not accessible (login required)")
        
        driver.quit()
        
        print(f"\n✅ Captured {len(screenshots)} screenshots")
        return screenshots
        
    except Exception as e:
        print(f"❌ Error capturing screenshots: {e}")
        driver.quit()
        return []

if __name__ == '__main__':
    screenshots = capture_app_screenshots()
    if screenshots:
        print(f"\n📁 Screenshots available:")
        for ss in screenshots:
            print(f"   {ss}")
    else:
        print("\n⚠️  Real screenshots not captured")
        print("   Using placeholder screenshots in presentation instead")
