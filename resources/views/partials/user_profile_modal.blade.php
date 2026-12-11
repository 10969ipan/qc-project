@if(Auth::check())
@php
    $profileUser = Auth::user();
    $profilePlantName = $profileUser->plant ? $profileUser->plant->name : '-';
    $profileRoleName = $profileUser->role_display_name ?? strtoupper($profileUser->role ?? 'STAFF');
@endphp
<div class="modal fade" id="modalUserProfile" tabindex="-1" role="dialog" aria-labelledby="modalUserProfileLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" id="modalUserProfileLabel" style="font-size: 1rem;">
                    Profil Saya
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formUserProfile" action="{{ route('profile.update') }}" method="POST" class="ajax-form no-loader" novalidate>
                @csrf
                @method('PUT')
                <div class="modal-body px-4 py-3" style="background-color: #f8fafc;">
                    <div id="profile-form-errors" class="alert alert-danger small d-none mb-3 py-2 px-3"></div>

                    <div class="bg-white border rounded p-3 mb-3">
                        <div class="small font-weight-bold text-muted text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.04em;">
                            Informasi Akun (Tidak Dapat Diubah)
                        </div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-gray-700 mb-1">Email</label>
                            <input type="text" class="form-control form-control-sm bg-light text-muted" value="{{ $profileUser->email ?? '-' }}" disabled readonly>
                        </div>
                        <div class="row">
                            <div class="col-sm-6 form-group mb-0">
                                <label class="small font-weight-bold text-gray-700 mb-1">Plant</label>
                                <input type="text" class="form-control form-control-sm bg-light text-muted" value="{{ $profilePlantName }}" disabled readonly>
                            </div>
                            <div class="col-sm-6 form-group mb-0">
                                <label class="small font-weight-bold text-gray-700 mb-1">Role</label>
                                <input type="text" class="form-control form-control-sm bg-light text-muted" value="{{ $profileRoleName }}" disabled readonly>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border rounded p-3">
                        <div class="form-group mb-3">
                            <label for="profile_name_input" class="small font-weight-bold text-gray-800 mb-1">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name" id="profile_name_input" class="form-control form-control-sm no-autoupper"
                                value="{{ $profileUser->name }}" required maxlength="255" placeholder="Masukkan nama lengkap">
                            <div id="error_profile_name" class="text-danger small mt-1 d-none" style="font-size: 0.75rem;"></div>
                        </div>

                        <hr class="my-3">
                        <div class="small font-weight-bold text-muted text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.04em;">
                            Ubah Password <span class="text-lowercase font-weight-normal">(kosongkan jika tidak ingin mengubah)</span>
                        </div>
                        <div class="form-group mb-2">
                            <label for="profile_current_password" class="small font-weight-bold text-gray-700 mb-1">Password Saat Ini</label>
                            <div class="input-group input-group-sm">
                                <input type="password" name="current_password" id="profile_current_password" class="form-control no-autoupper"
                                    autocomplete="current-password" placeholder="Masukkan password saat ini">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary btn-toggle-profile-password" data-target="#profile_current_password" title="Lihat / Sembunyikan Password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div id="error_profile_current_password" class="text-danger small mt-1 d-none" style="font-size: 0.75rem;"></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6 form-group mb-0">
                                <label for="profile_new_password" class="small font-weight-bold text-gray-700 mb-1">Password Baru</label>
                                <div class="input-group input-group-sm">
                                    <input type="password" name="new_password" id="profile_new_password" class="form-control no-autoupper"
                                        autocomplete="new-password" minlength="6" placeholder="Min. 6 karakter">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary btn-toggle-profile-password" data-target="#profile_new_password" title="Lihat / Sembunyikan Password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="error_profile_new_password" class="text-danger small mt-1 d-none" style="font-size: 0.75rem;"></div>
                            </div>
                            <div class="col-sm-6 form-group mb-0">
                                <label for="profile_new_password_confirmation" class="small font-weight-bold text-gray-700 mb-1">Konfirmasi Password</label>
                                <div class="input-group input-group-sm">
                                    <input type="password" name="new_password_confirmation" id="profile_new_password_confirmation" class="form-control no-autoupper"
                                        autocomplete="new-password" minlength="6" placeholder="Ulangi password baru">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary btn-toggle-profile-password" data-target="#profile_new_password_confirmation" title="Lihat / Sembunyikan Password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="error_profile_new_password_confirmation" class="text-danger small mt-1 d-none" style="font-size: 0.75rem;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2 px-4" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-light border btn-sm px-3 font-weight-bold" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSaveUserProfile" class="btn btn-primary btn-sm px-4 font-weight-bold shadow-sm">
                        <i class="fas fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
