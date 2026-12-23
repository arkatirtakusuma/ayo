// Alpine.js — untuk form interaktif (konsep kampung, radio mode, dll)
window.Alpine = Alpine;
Alpine.start();

import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

window.TomSelect = TomSelect;

import Alpine from 'alpinejs';
import {
    createIcons,
    // Navigation
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight, ChevronsUpDown,
    Menu, X, Plus, Trash2, Edit, Download, DownloadCloud, Upload, Filter, ExternalLink,
    Copy, CopyPlus, CornerUpLeft, Wrench, RefreshCw,
    // Hero & section
    Sparkles, Eye, Shield, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle, CheckCircle2, AlertCircle, AlertTriangle, Info, Pencil, PencilLine,
    StarX, Wallet, Layers, Flag, Crosshair, Activity, Landmark,
    // Fitur
    MapPin, Clock, MessageCircle, Bug, PlusCircle, PlayCircle, StopCircle,
    // Form & auth
    Mail, Lock, Unlock, KeyRound, Phone, User, Users, List, ListChecks,
    // Operator dashboard
    Inbox, FileText, BarChart2, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, LogOut, LayoutDashboard, FolderOpen, BookOpen, Book,
    TrendingUp, TrendingDown, ArrowUpDown, Calendar, CalendarX, Target, Tag, Tags,
    ArrowDownToLine, BellOff, FileCheck, XCircle, ArrowRightCircle,
    Undo2, Briefcase, Printer, Cpu, Settings2, History, CalendarCog,
    Power, PowerCircle, BrainCircuit, GitCompare, Compass, Files,
    Trophy, GitMerge, Heart, HeartHandshake, PieChart, Database, DatabaseCheck,
    // Utility
    Loader2, MapPinned, Camera, Image, Save, Home, Building, Building2, Banknote,
    ClipboardCheck, ClipboardList, Archive, Gavel, Flame, Calculator, RotateCcw,
} from 'lucide';

const icons = {
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight, ChevronsUpDown,
    Menu, X, Plus, Trash2, Edit, Download, DownloadCloud, Upload, Filter, ExternalLink,
    Copy, CopyPlus, CornerUpLeft, Wrench, RefreshCw,
    Sparkles, Eye, Shield, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle, CheckCircle2, AlertCircle, AlertTriangle, Info, Pencil,  PencilLine,
    StarX, Wallet, Layers, Flag, Crosshair, Activity, Landmark,
    MapPin, Clock, MessageCircle, Bug, PlusCircle, PlayCircle, StopCircle,
    Mail, Lock, Unlock, KeyRound, Phone, User, Users, List, ListChecks,
    Inbox, FileText,BarChart2, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, LogOut, LayoutDashboard, FolderOpen, BookOpen, Book,
    TrendingUp, TrendingDown, ArrowUpDown, Calendar,CalendarX, Target, Tag, Tags,
    ArrowDownToLine, BellOff, FileCheck, XCircle, ArrowRightCircle,
    Undo2, Briefcase, Printer, Cpu, Settings2, History, CalendarCog,
    Power, PowerCircle, BrainCircuit, GitCompare, Compass, Files,
    Trophy, GitMerge, Heart, HeartHandshake, PieChart, Database, DatabaseCheck,
    Loader2, MapPinned, Camera, Image, Save, Home, Building, Building2, Banknote,
    ClipboardCheck, ClipboardList, Archive, Gavel, Flame, Calculator, RotateCcw,
};

// Lucide icons
document.addEventListener('DOMContentLoaded', function() {
    createIcons({ icons });
});