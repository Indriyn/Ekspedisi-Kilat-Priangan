import 'package:flutter/material.dart';

import '../services/auth_service.dart';
import '../services/api_service.dart';

class ChangePasswordScreen extends StatefulWidget {
  final bool isFirstChange;
  final VoidCallback onSuccess;

  const ChangePasswordScreen({
    super.key,
    required this.isFirstChange,
    required this.onSuccess,
  });

  @override
  State<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends State<ChangePasswordScreen> {
  final _formKey = GlobalKey<FormState>();

  final _oldPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmationController = TextEditingController();

  late final AuthService _authService;

  bool _isLoading = false;
  bool _showOldPassword = false;
  bool _showNewPassword = false;
  bool _showConfirmation = false;

  @override
  void initState() {
    super.initState();
    _authService = AuthService(apiService: ApiService());
  }

  @override
  void dispose() {
    _oldPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmationController.dispose();
    _authService.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    try {
      if (widget.isFirstChange) {
        await _authService.changeFirstPassword(
          password: _newPasswordController.text,
          passwordConfirmation: _confirmationController.text,
        );
      } else {
        await _authService.changePassword(
          oldPassword: _oldPasswordController.text,
          newPassword: _newPasswordController.text,
          passwordConfirmation: _confirmationController.text,
        );
      }

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Password berhasil diperbarui.'),
          backgroundColor: Colors.green,
        ),
      );

      widget.onSuccess();
    } on ApiException catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: Colors.red),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Terjadi kesalahan. Silakan coba lagi.'),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Widget _passwordField({
    required String label,
    required TextEditingController controller,
    required bool visible,
    required VoidCallback toggleVisibility,
    bool requiredOldPassword = false,
    String? Function(String?)? validator,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontWeight: FontWeight.w600)),
        const SizedBox(height: 8),
        TextFormField(
          controller: controller,
          obscureText: !visible,
          enabled: !_isLoading,
          decoration: InputDecoration(
            hintText: 'Masukkan $label',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            suffixIcon: IconButton(
              onPressed: toggleVisibility,
              icon: Icon(visible ? Icons.visibility_off : Icons.visibility),
            ),
          ),
          validator:
              validator ??
              (value) {
                if (value == null || value.isEmpty) {
                  return '$label wajib diisi.';
                }

                if (!requiredOldPassword && value.length < 8) {
                  return 'Password minimal 8 karakter.';
                }

                return null;
              },
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    const primaryColor = Color(0xFFB82F59);

    return Scaffold(
      appBar: AppBar(
        title: Text(
          widget.isFirstChange ? 'Ganti Password Pertama' : 'Ubah Password',
        ),
        backgroundColor: primaryColor,
        foregroundColor: Colors.white,
        automaticallyImplyLeading: !widget.isFirstChange,
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const SizedBox(height: 16),
                const Icon(Icons.lock_reset, size: 64, color: primaryColor),
                const SizedBox(height: 16),
                Text(
                  widget.isFirstChange
                      ? 'Buat Password Baru'
                      : 'Perbarui Password',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  widget.isFirstChange
                      ? 'Untuk keamanan akun, silakan ganti password sementara sebelum melanjutkan.'
                      : 'Masukkan password lama dan buat password baru.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Colors.grey.shade600),
                ),
                const SizedBox(height: 32),

                if (!widget.isFirstChange) ...[
                  _passwordField(
                    label: 'Password Lama',
                    controller: _oldPasswordController,
                    visible: _showOldPassword,
                    requiredOldPassword: true,
                    toggleVisibility: () {
                      setState(() {
                        _showOldPassword = !_showOldPassword;
                      });
                    },
                  ),
                  const SizedBox(height: 20),
                ],

                _passwordField(
                  label: 'Password Baru',
                  controller: _newPasswordController,
                  visible: _showNewPassword,
                  toggleVisibility: () {
                    setState(() {
                      _showNewPassword = !_showNewPassword;
                    });
                  },
                ),
                const SizedBox(height: 20),

                _passwordField(
                  label: 'Konfirmasi Password Baru',
                  controller: _confirmationController,
                  visible: _showConfirmation,
                  toggleVisibility: () {
                    setState(() {
                      _showConfirmation = !_showConfirmation;
                    });
                  },
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Konfirmasi password wajib diisi.';
                    }

                    if (value != _newPasswordController.text) {
                      return 'Konfirmasi password tidak sama.';
                    }

                    return null;
                  },
                ),
                const SizedBox(height: 32),

                SizedBox(
                  height: 50,
                  child: ElevatedButton(
                    onPressed: _isLoading ? null : _submit,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: primaryColor,
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: _isLoading
                        ? const SizedBox(
                            width: 22,
                            height: 22,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Text(
                            'Simpan Password',
                            style: TextStyle(fontWeight: FontWeight.bold),
                          ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
