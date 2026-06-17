import os
import glob

files_to_fix = [
    "ai-api/admins.php",
    "ai-api/attendance.php",
    "ai-api/geofence.php",
    "ai-api/users.php",
    "backend/admin_actions.php",
    "backend/login_action.php",
    "backend/register_action.php",
    "backend/user_actions.php",
    "database/create_admin.php",
    "frontend/admins.php",
    "frontend/attendance.php",
    "frontend/dashboard.php",
    "frontend/mark_attendance.php",
    "frontend/register_face.php",
    "frontend/user_dashboard.php",
    "frontend/users.php"
]

base_dir = r"c:\Users\Dhanu\Desktop\AI attendance system"

for rel_path in files_to_fix:
    path = os.path.join(base_dir, rel_path)
    if os.path.exists(path):
        with open(path, "r", encoding="utf-8") as f:
            content = f.read()
        
        # Check if already fixed
        if "/** @var mysqli $con */" in content:
            continue
            
        # Try to find a place to insert
        if "require_once '../database/config.php';" in content:
            content = content.replace(
                "require_once '../database/config.php';", 
                "require_once '../database/config.php';\n/** @var mysqli $con */"
            )
        elif "require_once 'database/config.php';" in content:
            content = content.replace(
                "require_once 'database/config.php';", 
                "require_once 'database/config.php';\n/** @var mysqli $con */"
            )
        elif "require_once '../database/config.php'" in content:
            content = content.replace(
                "require_once '../database/config.php'", 
                "require_once '../database/config.php'\n/** @var mysqli $con */"
            )
        elif 'require_once "../database/config.php";' in content:
            content = content.replace(
                'require_once "../database/config.php";', 
                'require_once "../database/config.php";\n/** @var mysqli $con */'
            )
        elif "require '../database/config.php';" in content:
            content = content.replace(
                "require '../database/config.php';", 
                "require '../database/config.php';\n/** @var mysqli $con */"
            )
        elif "include '../database/config.php';" in content:
            content = content.replace(
                "include '../database/config.php';", 
                "include '../database/config.php';\n/** @var mysqli $con */"
            )
        else:
            print(f"Could not find require_once in {path}")
            continue
            
        with open(path, "w", encoding="utf-8") as f:
            f.write(content)
        print(f"Fixed {path}")
    else:
        print(f"File not found: {path}")

