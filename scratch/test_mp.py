import mediapipe as mp
print(dir(mp))
try:
    import mediapipe.solutions.face_mesh as fm
    print("Success: mediapipe.solutions.face_mesh imported")
except ImportError as e:
    print(f"ImportError: {e}")
