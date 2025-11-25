import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/react';
import React, { useState } from 'react';
import { Upload, CheckCircle, XCircle, FileSpreadsheet, AlertCircle } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

export default function Dashboard() {
    const [file, setFile] = useState<File | null>(null);
    const [loading, setLoading] = useState(false);
    const [result, setResult] = useState<any>(null);
    const [error, setError] = useState<string | null>(null);

    const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const selectedFile = e.target.files?.[0];
        if (selectedFile) {
            if (!selectedFile.name.match(/\.(xlsx|xls)$/)) {
                setError('Por favor seleccione un archivo Excel válido (.xlsx o .xls)');
                setFile(null);
                return;
            }
            setFile(selectedFile);
            setError(null);
            setResult(null);
        }
    };

    const handleUpload = async () => {
        if (!file) {
            setError('Por favor seleccione un archivo');
            return;
        }

        setLoading(true);
        setError(null);

        const formData = new FormData();
        formData.append('archivo', file);

        // Opción A: Usando Inertia Router (maneja CSRF automáticamente)
        router.post('/afiliados/importar', formData, {
            forceFormData: true,
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page: any) => {
                const data = page.props.flash || {};
                setResult({
                    success: true,
                    insertados: data.insertados || 0,
                    duplicados: data.duplicados || 0,
                    errores: data.errores || 0,
                    mensaje: data.mensaje || 'Carga completada exitosamente'
                });
                setFile(null);
                const fileInput = document.getElementById('file-upload') as HTMLInputElement;
                if (fileInput) fileInput.value = '';
                setLoading(false);
            },
            onError: (errors: any) => {
                setError(errors.mensaje || Object.values(errors)[0] as string || 'Error al procesar el archivo');
                setResult(null);
                setLoading(false);
            },
            onFinish: () => {
                setLoading(false);
            }
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard - Gestión de Afiliados" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                
                <div className="grid auto-rows-min gap-4 md:grid-cols-3">
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                        <div className="relative z-10 flex h-full items-center justify-center p-6">
                            <div className="text-center">
                                <p className="text-3xl font-bold text-neutral-900 dark:text-neutral-100">
                                    {result ? result.insertados : '-'}
                                </p>
                                <p className="text-sm text-neutral-600 dark:text-neutral-400 mt-2">
                                    Registros Cargados
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                        <div className="relative z-10 flex h-full items-center justify-center p-6">
                            <div className="text-center">
                                <p className="text-3xl font-bold text-yellow-600 dark:text-yellow-400">
                                    {result ? result.duplicados : '-'}
                                </p>
                                <p className="text-sm text-neutral-600 dark:text-neutral-400 mt-2">
                                    Duplicados Omitidos
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                        <div className="relative z-10 flex h-full items-center justify-center p-6">
                            <div className="text-center">
                                <p className="text-3xl font-bold text-red-600 dark:text-red-400">
                                    {result ? result.errores : '-'}
                                </p>
                                <p className="text-sm text-neutral-600 dark:text-neutral-400 mt-2">
                                    Errores Detectados
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Área de carga */}
                <div className="relative flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                    
                    <div className="relative z-10 h-full overflow-y-auto p-6">

                        <div className="mb-6">
                            <h1 className="text-2xl font-bold text-neutral-900 dark:text-white mb-2">
                                Sistema de Gestión de Afiliados
                            </h1>
                            <p className="text-neutral-600 dark:text-neutral-400">
                                Carga masiva de afiliados desde archivo Excel
                            </p>
                        </div>

                        {/* Instrucciones */}
                        <div className="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                            <div className="flex items-start gap-3">
                                <AlertCircle className="w-5 h-5 text-blue-600 dark:text-blue-400 mt-0.5" />
                                <div className="text-sm text-blue-900 dark:text-blue-100">
                                    <p className="font-semibold mb-1">Instrucciones importantes:</p>
                                    <ul className="list-disc list-inside space-y-1 text-blue-800 dark:text-blue-200">
                                        <li>El archivo debe ser formato Excel (.xlsx o .xls)</li>
                                        <li>Debe contener una pestaña llamada <strong>"Base nominal"</strong></li>
                                        <li>Los datos deben estar en las columnas C hasta R</li>
                                        <li>La carga inicia desde la fila 3 (fila 1 y 2 son encabezados)</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {/* Subir archivo */}
                        <div className="border-2 border-dashed border-neutral-300 dark:border-neutral-600 rounded-xl p-8 text-center hover:border-blue-500 dark:hover:border-blue-400 transition-colors bg-white dark:bg-neutral-800/50">
                            <div className="flex flex-col items-center gap-4">
                                <div className="p-4 bg-blue-100 dark:bg-blue-900/30 rounded-full">
                                    <FileSpreadsheet className="w-12 h-12 text-blue-600 dark:text-blue-400" />
                                </div>

                                <div>
                                    <label 
                                        htmlFor="file-upload" 
                                        className="cursor-pointer inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors"
                                    >
                                        <Upload className="w-5 h-5" />
                                        Seleccionar archivo Excel
                                    </label>
                                    <input
                                        id="file-upload"
                                        type="file"
                                        accept=".xlsx,.xls"
                                        onChange={handleFileChange}
                                        className="hidden"
                                    />
                                </div>

                                {file && (
                                    <div className="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-300">
                                        <CheckCircle className="w-4 h-4 text-green-500" />
                                        <span className="font-medium">{file.name}</span>
                                        <span className="text-neutral-500">
                                            ({(file.size / 1024).toFixed(2)} KB)
                                        </span>
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* Botón de subir */}
                        {file && (
                            <div className="mt-6">
                                <button
                                    onClick={handleUpload}
                                    disabled={loading}
                                    className="w-full py-3 px-6 bg-green-600 hover:bg-green-700 disabled:bg-neutral-400 disabled:cursor-not-allowed text-white font-semibold rounded-lg transition-colors flex items-center justify-center gap-2"
                                >
                                    {loading ? (
                                        <>
                                            <div className="w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                                            Procesando...
                                        </>
                                    ) : (
                                        <>
                                            <Upload className="w-5 h-5" />
                                            Cargar archivo
                                        </>
                                    )}
                                </button>
                            </div>
                        )}

                        {/* Error */}
                        {error && (
                            <div className="mt-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                                <div className="flex items-start gap-3">
                                    <XCircle className="w-5 h-5 text-red-600 dark:text-red-400 mt-0.5" />
                                    <div>
                                        <p className="font-semibold text-red-900 dark:text-red-100">Error</p>
                                        <p className="text-sm text-red-800 dark:text-red-200">{error}</p>
                                    </div>
                                </div>
                            </div>
                        )}

                        {/* Resultado */}
                        {result && result.success && (
                            <div className="mt-6 p-6 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
                                <div className="flex items-start gap-3 mb-4">
                                    <CheckCircle className="w-6 h-6 text-green-600 dark:text-green-400" />
                                    <div>
                                        <p className="font-semibold text-green-900 dark:text-green-100 text-lg">
                                            {result.mensaje}
                                        </p>
                                    </div>
                                </div>

                                <div className="grid grid-cols-3 gap-4 mt-4">
                                    <div className="bg-white dark:bg-neutral-700 p-4 rounded-lg text-center">
                                        <p className="text-3xl font-bold text-green-600 dark:text-green-400">
                                            {result.insertados}
                                        </p>
                                        <p className="text-sm text-neutral-600 dark:text-neutral-400 mt-1">
                                            Registros insertados
                                        </p>
                                    </div>
                                    
                                    <div className="bg-white dark:bg-neutral-700 p-4 rounded-lg text-center">
                                        <p className="text-3xl font-bold text-yellow-600 dark:text-yellow-400">
                                            {result.duplicados}
                                        </p>
                                        <p className="text-sm text-neutral-600 dark:text-neutral-400 mt-1">
                                            Duplicados omitidos
                                        </p>
                                    </div>
                                    
                                    <div className="bg-white dark:bg-neutral-700 p-4 rounded-lg text-center">
                                        <p className="text-3xl font-bold text-red-600 dark:text-red-400">
                                            {result.errores}
                                        </p>
                                        <p className="text-sm text-neutral-600 dark:text-neutral-400 mt-1">
                                            Errores
                                        </p>
                                    </div>
                                </div>
                            </div>
                        )}

                        <div className="grid md:grid-cols-3 gap-4 mt-6">
                            <div className="bg-white dark:bg-neutral-800 p-6 rounded-xl shadow-lg border border-sidebar-border/70 dark:border-sidebar-border">
                                <h3 className="font-semibold text-neutral-900 dark:text-white mb-2">
                                    Frecuencia de Carga
                                </h3>
                                <p className="text-sm text-neutral-600 dark:text-neutral-400">
                                    Actualice los datos cada 15-20 días
                                </p>
                            </div>
                            
                            <div className="bg-white dark:bg-neutral-800 p-6 rounded-xl shadow-lg border border-sidebar-border/70 dark:border-sidebar-border">
                                <h3 className="font-semibold text-neutral-900 dark:text-white mb-2">
                                    Validación Automática
                                </h3>
                                <p className="text-sm text-neutral-600 dark:text-neutral-400">
                                    Sistema detecta duplicados automáticamente
                                </p>
                            </div>
                            
                            <div className="bg-white dark:bg-neutral-800 p-6 rounded-xl shadow-lg border border-sidebar-border/70 dark:border-sidebar-border">
                                <h3 className="font-semibold text-neutral-900 dark:text-white mb-2">
                                    Formato Requerido
                                </h3>
                                <p className="text-sm text-neutral-600 dark:text-neutral-400">
                                    Excel con pestaña "Base nominal"
                                </p>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </AppLayout>
    );
}